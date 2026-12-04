#!/usr/bin/env bash
# ShitaConnect on a server: install, update, back up.
#
#   deploy/shita.sh install [domain]   first installation (default: shitaconnect.futureforce.ma)
#   deploy/shita.sh proxy              shared server only: add the domain to the other proxy (Caddy) and reload it
#   deploy/shita.sh update             after "git pull": rebuild and restart
#   deploy/shita.sh set <KEY>          write a setting into .env, value read from standard input
#   deploy/shita.sh admin <email>      create or promote a Shita administrator
#   deploy/shita.sh backup             database + uploaded files into ./backups
#   deploy/shita.sh status | logs      state of the containers / application logs
#
# "install" never touches another application's containers or files. When
# another proxy already holds ports 80/443, it prints the few lines that proxy
# needs; "proxy" adds them for you, and is only ever run on request.
set -euo pipefail

cd "$(dirname "$0")/.."

env_value() { grep -E "^$1=" .env 2>/dev/null | tail -1 | cut -d= -f2- | tr -d '"' || true; }
set_env() { # set_env KEY VALUE — any character is safe in VALUE
    local rest
    rest="$(grep -vE "^$1=" .env || true)"
    { printf '%s\n' "$rest"; printf '%s=%s\n' "$1" "$2"; } > .env.new
    chmod 600 .env.new
    mv .env.new .env
}

compose() {
    local mode
    mode="$(env_value DEPLOY_MODE)"
    docker compose --env-file .env -f deploy/docker-compose.prod.yml -f "deploy/docker-compose.${mode:-caddy}.yml" "$@"
}

need_docker() {
    docker compose version >/dev/null 2>&1 || { echo "Docker et son extension « compose » sont nécessaires sur ce serveur." >&2; exit 1; }
}

port_owner() { # prints the container publishing host port $1, if any
    docker ps --format '{{.Names}} {{.Ports}}' | awk -v p=":$1->" 'index($0, p) { print $1; exit }'
}

install() {
    need_docker
    local domain="${1:-shitaconnect.futureforce.ma}"

    if [ ! -f .env ]; then
        cp deploy/env.production.example .env
        chmod 600 .env
        set_env APP_KEY "base64:$(openssl rand -base64 32)"
        set_env DB_PASSWORD "$(openssl rand -hex 24)"
        echo "Fichier .env créé (clé de l’application et mot de passe de la base générés)."
    fi

    set_env APP_DOMAIN "$domain"
    set_env APP_URL "https://$domain"

    # Who holds the web ports? Ours from an earlier run, nobody, or another application.
    local owner
    owner="$(port_owner 443)"
    [ -n "$owner" ] || owner="$(port_owner 80)"

    if [ -z "$owner" ] || [[ "$owner" == shitaconnect-* ]]; then
        if [ -z "$owner" ] && command -v ss >/dev/null && ss -ltn 2>/dev/null | grep -qE ':(80|443)\s'; then
            echo "Les ports 80/443 sont occupés par un programme hors Docker (nginx, apache…)." >&2
            echo "Indiquez DEPLOY_MODE=shared et PROXY_NETWORK dans .env, ou libérez ces ports, puis relancez." >&2
            exit 1
        fi
        set_env DEPLOY_MODE caddy
        echo "Ports 80/443 libres : ShitaConnect installe son propre proxy (certificat automatique)."
    else
        local network
        network="$(docker inspect "$owner" --format '{{range $name, $_ := .NetworkSettings.Networks}}{{$name}}{{"\n"}}{{end}}' | head -1)"
        set_env DEPLOY_MODE shared
        set_env PROXY_NETWORK "$network"
        echo "Les ports 80/443 sont tenus par le conteneur « $owner » (réseau « $network »)."
        echo "ShitaConnect s’installe derrière lui, sans le modifier."
    fi

    compose build shitaconnect-app
    compose up -d
    wait_healthy

    if [ "$(env_value DEPLOY_MODE)" = shared ]; then
        cat <<NOTE

────────────────────────────────────────────────────────────────────────────
ShitaConnect tourne, mais n’est pas encore visible sur internet.
Il reste UNE modification, dans le proxy « $owner » : ajouter ce bloc à son
Caddyfile, puis recharger Caddy (sans coupure).

$domain {
    encode zstd gzip
    reverse_proxy shitaconnect-app:8080
}

Pour le faire automatiquement (copie de secours, vérification, rechargement) :

    deploy/shita.sh proxy

« install » ne le fait jamais seul : ce fichier appartient à une autre application.
────────────────────────────────────────────────────────────────────────────
NOTE
    else
        echo "Site en ligne : https://$domain (le certificat peut prendre une minute)."
    fi

    [ "$(env_value MAIL_MAILER)" != log ] || echo "ATTENTION : MAIL_MAILER=log — aucun e-mail ne part. Renseignez MAIL_* dans .env puis : deploy/shita.sh update"
    echo "Créez maintenant le premier administrateur : deploy/shita.sh admin vous@exemple.ma"
}

# Shared server: add our domain to the Caddy that holds ports 80/443. The file
# belongs to another application, so: only on request, one appended block,
# a backup first, and the previous file is put back if Caddy rejects the result.
proxy() {
    need_docker
    [ "$(env_value DEPLOY_MODE)" = shared ] || { echo "Rien à faire : ShitaConnect a son propre proxy sur ce serveur."; return 0; }

    local domain owner file backup
    domain="$(env_value APP_DOMAIN)"
    owner="$(port_owner 443)"
    [ -n "$owner" ] || owner="$(port_owner 80)"
    [ -n "$owner" ] || { echo "Aucun conteneur ne tient les ports 80/443." >&2; exit 1; }
    docker exec "$owner" caddy version >/dev/null 2>&1 || { echo "« $owner » n’est pas un proxy Caddy : ajoutez le domaine à la main." >&2; exit 1; }

    file="$(docker inspect "$owner" --format '{{range .Mounts}}{{if eq .Destination "/etc/caddy/Caddyfile"}}{{.Source}}{{end}}{{end}}')"
    [ -n "$file" ] && [ -f "$file" ] || { echo "Caddyfile de « $owner » introuvable sur le serveur : ajoutez le domaine à la main." >&2; exit 1; }

    if grep -qF "$domain" "$file"; then
        echo "« $domain » est déjà déclaré dans $file."
    else
        backup="$file.avant-shitaconnect.$(date +%Y%m%d-%H%M%S)"
        cp -p "$file" "$backup"
        # Appended in place: the container sees this very file.
        printf '\n%s {\n    encode zstd gzip\n    reverse_proxy shitaconnect-app:8080\n}\n' "$domain" >> "$file"

        if ! docker exec "$owner" caddy validate --config /etc/caddy/Caddyfile >/dev/null 2>&1; then
            cat "$backup" > "$file"
            echo "Caddy refuse la nouvelle configuration : le fichier d’origine a été remis, rien n’a changé." >&2
            exit 1
        fi
        echo "Bloc ajouté à $file (copie de l’original : $backup)."
    fi

    # A reload keeps every existing site up; an invalid file is refused by Caddy.
    docker exec "$owner" caddy reload --config /etc/caddy/Caddyfile
    echo "Proxy rechargé : https://$domain (le certificat peut prendre une minute)."
}

wait_healthy() {
    echo -n "Démarrage de l’application"
    for _ in $(seq 1 60); do
        if [ "$(docker inspect --format '{{.State.Health.Status}}' "$(compose ps -q shitaconnect-app)" 2>/dev/null)" = healthy ]; then
            echo " — prête."
            return 0
        fi
        echo -n "."
        sleep 3
    done
    echo
    echo "L’application ne répond pas. Journal :" >&2
    compose logs --tail 40 shitaconnect-app >&2
    exit 1
}

update() {
    need_docker
    compose build shitaconnect-app
    compose up -d
    wait_healthy
}

backup() {
    need_docker
    local dir stamp
    stamp="$(date +%Y%m%d-%H%M%S)"
    dir="backups/$stamp"
    mkdir -p "$dir"
    chmod 700 backups
    compose exec -T shitaconnect-db sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" --no-owner' | gzip > "$dir/database.sql.gz"
    compose exec -T shitaconnect-app tar -C /var/www/html/storage -czf - app > "$dir/files.tar.gz"
    echo "Sauvegarde écrite dans $dir (à copier hors du serveur)."
}

case "${1:-}" in
    install) install "${2:-}" ;;
    proxy) proxy ;;
    set)
        [[ "${2:-}" =~ ^[A-Z][A-Z0-9_]*$ ]] || { echo "Usage : deploy/shita.sh set CLE < valeur" >&2; exit 1; }
        [ -f .env ] || { echo "Lancez d’abord : deploy/shita.sh install" >&2; exit 1; }
        value="$(cat)"
        case "$value" in
            *"'"*) echo "La valeur ne doit pas contenir d’apostrophe." >&2; exit 1 ;;
            *[!A-Za-z0-9_.@:/+=-]*) value="'$value'" ;; # quoted: taken literally, no $ expansion
        esac
        set_env "$2" "$value"
        ;;
    update) update ;;
    admin) [ -n "${2:-}" ] || { echo "Usage : deploy/shita.sh admin <email>" >&2; exit 1; }; compose exec shitaconnect-app php artisan shita:admin "$2" ;;
    demo) shift; compose exec shitaconnect-app php artisan shita:demo "$@" ;;
    backup) backup ;;
    status) compose ps ;;
    logs) compose logs --tail "${2:-100}" shitaconnect-app ;;
    *) sed -n '2,11p' "$0" | sed 's/^# \{0,1\}//' ;;
esac
