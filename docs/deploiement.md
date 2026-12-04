# Déployer ShitaConnect

Cible : `https://shitaconnect.futureforce.ma`, sur un serveur Ubuntu avec Docker
(le même type d’installation que Derma-360 : conteneurs Docker, PostgreSQL,
proxy Caddy pour le certificat).

ShitaConnect a **sa propre base de données et ses propres conteneurs**. Rien
n’est partagé avec une autre application, et le script d’installation ne
modifie jamais les fichiers ni les conteneurs d’une autre application.

## Avant de commencer

1. **DNS** : créer un enregistrement `A` pour `shitaconnect.futureforce.ma`
   pointant vers l’adresse IP du serveur.
2. **E-mail** : un compte SMTP (par exemple une boîte `no-reply@futureforce.ma`).
   Sans lui personne ne peut s’inscrire, car chaque membre doit confirmer son
   adresse e-mail.
3. **Accès au dépôt** depuis le serveur (clé de déploiement GitHub, comme pour
   Derma-360).

## Déploiement automatique (GitHub Actions)

Pousser la branche `production` met le site en ligne : GitHub se connecte au
serveur en SSH, envoie le code, puis lance `deploy/shita.sh install`. Rien
d’autre n’est à installer sur le serveur que Docker.

À régler une fois dans le dépôt GitHub, _Settings → Secrets and variables → Actions_ :

| Secret                                                | Valeur                                       |
| ----------------------------------------------------- | -------------------------------------------- |
| `DEPLOY_HOST`                                         | Adresse IP du serveur                        |
| `DEPLOY_USER`                                         | Utilisateur SSH (autorisé à lancer `docker`) |
| `DEPLOY_SSH_KEY`                                      | Clé privée SSH de cet utilisateur            |
| `MAIL_HOST`, `MAIL_PORT`                              | Serveur SMTP et port (465 par défaut)        |
| `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Compte d’envoi                               |

| Variable           | Valeur                                                                                                                                                                       |
| ------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `ALLOW_PROXY_EDIT` | `true` pour autoriser l’ajout du domaine au Caddy d’une autre application sur un serveur partagé (un bloc ajouté, copie de secours, vérification, rechargement sans coupure) |

Le mieux est une clé SSH créée exprès pour ce déploiement, que l’on peut
révoquer sans toucher aux autres accès.

## Installation à la main

```bash
git clone git@github.com:FutureForceCompany/shitaconnect.git /srv/shitaconnect
```

```bash
cd /srv/shitaconnect && deploy/shita.sh install shitaconnect.futureforce.ma
```

Le script crée `.env` (clé de l’application et mot de passe de la base tirés au
hasard), construit l’image, démarre la base et l’application, applique les
migrations, puis regarde qui tient les ports 80 et 443 du serveur :

- **Personne** : ShitaConnect démarre son propre proxy Caddy, qui obtient le
  certificat tout seul. Le site est en ligne.
- **Une autre application** (cas d’un serveur partagé avec Derma-360) :
  ShitaConnect démarre **sans rien publier** et le script affiche le bloc à
  ajouter au `Caddyfile` de ce proxy. `deploy/shita.sh proxy` le fait pour vous
  (copie de secours, vérification par Caddy, rechargement sans coupure, retour
  au fichier d’origine si Caddy refuse). Cette étape n’est jamais lancée
  d’office : c’est la seule qui touche à l’autre application.

    ```
    shitaconnect.futureforce.ma {
        encode zstd gzip
        reverse_proxy shitaconnect-app:8080
    }
    ```

Ensuite :

```bash
nano .env
```

pour renseigner `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_USERNAME`,
`MAIL_PASSWORD`, puis :

```bash
deploy/shita.sh update
```

```bash
deploy/shita.sh admin vous@futureforce.ma
```

Cette dernière commande crée le premier administrateur Shita (celui qui valide
les inscriptions). Le jeu de démonstration (`db:seed`) refuse de s’installer en
production : ses comptes ont un mot de passe connu.

## Mises à jour

```bash
cd /srv/shitaconnect && git pull && deploy/shita.sh update
```

Les migrations s’appliquent au démarrage ; elles sont additives et les
commandes destructrices sont interdites en production.

## Inscriptions sans serveur de messagerie

Tant que `MAIL_*` n’est pas configuré, gardez `REQUIRE_EMAIL_VERIFICATION=false` dans `.env` : un nouveau membre
s’inscrit, arrive sur la page « en attente de vérification », et l’équipe Shita l’approuve depuis l’administration.
Une fois le SMTP en place, repassez à `true` pour exiger aussi la confirmation de l’adresse e-mail.

```bash
echo false | deploy/shita.sh set REQUIRE_EMAIL_VERIFICATION
```

## Réseau de démonstration

Pour essayer le produit comme en conditions réelles : des centaines de membres vérifiés, organismes, relations,
publications (sondages, republications, commentaires, réactions), groupes, événements, offres, remplacements,
annonces, demandes d’avis, messages, notifications, inscriptions en attente et signalements. Tout est inventé.

```bash
deploy/shita.sh demo --members=300 --password='UnMotDePasseSolide'
```

Comptes créés (même mot de passe pour tous) : `admin@demo.shitaconnect.ma`, `medecin@…`, `pharmacien@…`,
`biologiste@…`, `infirmier@…`, `dentiste@…`, `etudiant@…`, `fournisseur@…`, `directeur@…`, puis `membre1@…`,
`membre2@…`. Les inscriptions à approuver sont `demande1@…`, `demande2@…`.

- `deploy/shita.sh demo --fresh --members=500 --password='…'` remplace le réseau de démonstration ;
- `deploy/shita.sh demo --purge` le supprime entièrement, sans toucher aux vrais comptes.

## Sauvegardes

```bash
deploy/shita.sh backup
```

écrit la base (`pg_dump`) et les fichiers envoyés par les membres dans
`backups/<date>/`. À planifier chaque nuit (cron) et à copier hors du serveur.

Restaurer : `gunzip -c database.sql.gz | docker compose … exec -T shitaconnect-db psql -U shitaconnect shitaconnect`,
puis extraire `files.tar.gz` dans le volume `storage`.

## Diagnostic

| Commande                 | Utilité                                 |
| ------------------------ | --------------------------------------- |
| `deploy/shita.sh status` | État des conteneurs                     |
| `deploy/shita.sh logs`   | Journal de l’application                |
| `https://…/up`           | Page de santé, à brancher sur une sonde |

## Applications mobiles

`mobile/www/site.json` pointe déjà vers `https://shitaconnect.futureforce.ma`.
Voir [mobile/README.md](../mobile/README.md) pour la publication sur les stores,
et `FIREBASE_CREDENTIALS` dans `.env` pour les notifications push.
