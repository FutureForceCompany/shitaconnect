# Handoff: deploy ShitaConnect on the Future Force VPS

For the Claude session that already deploys the Derma-360 / Dent-360 / Shitadoc
stacks (it has the SSH access; the ShitaConnect session is a cloud container
with none). The owner asked for ShitaConnect to go on the same server, "using
the same things as Derma-360". Confirm with the owner before acting on the
server.

## What it is

- Repo `FutureForceCompany/shitaconnect`, branch `claude/shitaconnect-mvp`
  (Laravel 13, Inertia/Vue, PostgreSQL). A separate application: own database,
  own containers, nothing shared with the other stacks.
- Domain: `shitaconnect.futureforce.ma`. The owner says the A record is already
  created on Cloudflare.
- Suggested path: `/srv/shitaconnect`. The compose project name is
  `shitaconnect` (set in the compose file).

## How it installs

1. Get the branch onto the server: `git clone` there, or the usual tarball +
   scp of `git ls-files` (leave out `mobile/`, `tests/`, `node_modules/`,
   `vendor/`, `.env`).
2. On the server:

    ```bash
    cd /srv/shitaconnect && deploy/shita.sh install shitaconnect.futureforce.ma
    ```

    It creates `.env` from `deploy/env.production.example` (random `APP_KEY`
    and database password), builds `deploy/Dockerfile`, starts
    `shitaconnect-db` (postgres:16) and `shitaconnect-app` (nginx + php-fpm on
    container port 8080); migrations run when the container starts. It never
    seeds: the demo seeder refuses to run in production.

Service names are deliberately unique (`shitaconnect-app`, `shitaconnect-db`)
so they cannot answer for an `app` or `postgres` service on a shared Docker
network.

When a container already publishes ports 80/443, the script switches to
"shared" mode: it attaches `shitaconnect-app` to that container's Docker
network (`PROXY_NETWORK` in `.env`) and publishes nothing itself. Read
`deploy/shita.sh`, `deploy/docker-compose.prod.yml` and
`deploy/docker-compose.shared.yml` first; they are short.

## The part that depends on the server

The ShitaConnect session does not know how the existing stacks share ports
80/443 (the `docker-compose.vps.yml` overlay is not in the repository it can
see). Route the new domain the same way as the other sites, to
`shitaconnect-app:8080`.

- If the edge is a Caddy container with a bind-mounted `Caddyfile`,
  `deploy/shita.sh proxy` does it: backup, one appended site block,
  `caddy validate`, reload, and the original file is put back if Caddy rejects
  the result. Tested on a local mock only.
- If the setup is different (host-level proxy, per-site config files, one
  proxy per stack…), do **not** use `proxy`: add the route the usual way and
  set `DEPLOY_MODE` / `PROXY_NETWORK` in `/srv/shitaconnect/.env` to match. If
  the scripts need changing for this server, say what the overlay does and the
  ShitaConnect session will adapt the repository.

## Constraints from the owner

- Derma-360 production and the live Shitadoc site must not be modified or
  restarted. The only acceptable change outside `/srv/shitaconnect` is adding
  the route for the new domain to the shared proxy, with a backup and a
  configuration check before a **reload** (not a restart).
- If Cloudflare proxies the record (orange cloud), SSL mode must be
  "Full (strict)"; the first certificate is simplest with "DNS only".

## After it is up

1. **Mail** — registration requires e-mail confirmation, so `MAIL_MAILER=log`
   is not enough. If the SMTP account of the other stacks is appropriate, set
   `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`,
   `MAIL_PASSWORD` in `/srv/shitaconnect/.env` (with
   `MAIL_FROM_NAME=ShitaConnect`) after checking with the owner, then
   `deploy/shita.sh update`. `printf '%s' value | deploy/shita.sh set KEY`
   writes one setting safely.
2. **First administrator** — `deploy/shita.sh admin <email>`. It prompts for a
   password, so it needs a terminal (`ssh -t`); ask the owner for the address.
3. **Check** — `deploy/shita.sh status`, then `/up` must answer 200 and
   `/login` 200 with "ShitaConnect" in the page.

## Known risk

The production image has never been built: the ShitaConnect sandbox blocks the
Alpine package mirror. The 119 tests pass (also on PostgreSQL 16) and the
compose files validate, but the first `install` is the first real build. The
asset stage needs PHP and Node together because the Vite build calls
`php artisan wayfinder:generate`. If the build or the start fails, give the
owner the last 60 lines of output for the ShitaConnect session to fix.
