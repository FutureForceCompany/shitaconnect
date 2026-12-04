# ShitaConnect

Le réseau professionnel **réservé aux professionnels de santé** — une marque de l’écosystème
Shita Health Systems (Shitadoc, ShitaTabib, ShitaLab, ShitaPharm, ShitaNetwork, ShitaConnect).

ShitaConnect reprend les fonctions de base d’un réseau professionnel (profil, relations, fil
d’actualité, pages d’organismes, offres, messagerie), mais **rien n’est public** : chaque compte est
vérifié par l’équipe Shita avant d’accéder au réseau.

## Ce qui existe

| Domaine            | Fonctionnalités                                                                                                                                                                                                                                                                                                                                      |
| ------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Accès              | Inscription avec profession et n° INPE / Ordre, e-mail confirmé, compte « en attente » jusqu’à validation par un administrateur. 2FA et clés d’accès (Fortify).                                                                                                                                                                                      |
| Profil             | Titre, profession, spécialité, ville, présentation, photo, expériences, formations, compétences recommandables, disponibilité, vues du profil.                                                                                                                                                                                                       |
| Réseau             | Invitations, acceptation / refus, relations, suggestions (même profession, même ville).                                                                                                                                                                                                                                                              |
| Fil                | Publications modifiables (texte, jusqu’à 4 images, document PDF ou sondage), mentions `@` avec suggestions et notification, mots-dièse suivis, image dans les commentaires, réactions, commentaires avec réponses, republication, enregistrement, mots-dièse, signalement. Encarts autour du fil. Onglets « Mon réseau » et « Toute la communauté ». |
| Organismes         | Pages d’hôpitaux, cliniques, cabinets, pharmacies, laboratoires, facultés, ordres, industrie… validées par l’équipe Shita. Abonnement, publication au nom de la page.                                                                                                                                                                                |
| Offres             | Postes, gardes, remplacements, stages publiés par les pages validées. Candidature (retirable) visible des seuls administrateurs de la page ; modification, clôture, réouverture.                                                                                                                                                                     |
| Groupes            | Groupes ouverts ou sur demande, discussions réservées aux membres, administration (demandes, rôles, retrait).                                                                                                                                                                                                                                        |
| Événements         | Présentiel ou en ligne, publics ou réservés à un groupe, inscription, annulation avec notification.                                                                                                                                                                                                                                                  |
| Entraide           | Avis entre confrères (demande adressée à une profession ou une spécialité, réponses privées, sans donnée patient), remplacements et gardes entre membres avec candidatures, petites annonces professionnelles (matériel, locaux, cession).                                                                                                           |
| Annuaire           | Carte des établissements validés, filtres par type, région, ville et « de garde ». Lien de prise de rendez-vous (Shitadoc ou autre) sur les pages.                                                                                                                                                                                                   |
| Carte et formation | Carte de visite avec code QR ; présence confirmée par l’organisateur d’un événement, attestation imprimable, formations suivies affichées sur le profil.                                                                                                                                                                                             |
| Messagerie         | Conversations privées, réservées aux relations.                                                                                                                                                                                                                                                                                                      |
| Notifications      | Invitations, réactions, candidatures, validation du compte.                                                                                                                                                                                                                                                                                          |
| Recherche          | Membres, organismes, offres et publications, filtre par profession.                                                                                                                                                                                                                                                                                  |
| Administration     | Vérification des membres et des pages, annuaire des membres (suspension, rétablissement), traitement des signalements (`/admin/...`).                                                                                                                                                                                                                |
| Mobile             | Application installable (PWA) : barre d’onglets sur téléphone, icônes, écran hors connexion. Applications Android et iOS pour les stores (coque Capacitor autour du site) avec notifications push : voir [mobile/README.md](mobile/README.md).                                                                                                       |

Le détail de chaque action possible, acteur par acteur, est dans
[docs/cas-d-usage.md](docs/cas-d-usage.md).

## Architecture

Une seule base de code pour le web et le mobile :

- **Laravel 13 · PHP 8.3+ · Inertia 3 · Vue 3 · TypeScript · Tailwind 4 · shadcn-vue · Fortify** — le
  même socle que Shitadoc, pour partager compétences, conventions et hébergement.
- **PWA** : l’interface est responsive « mobile d’abord » et installable sur Android, iOS et
  ordinateur depuis le navigateur (`public/manifest.webmanifest`, `public/sw.js`). Le service worker
  ne met en cache que les fichiers statiques : aucune page ni donnée de membre n’est stockée hors
  ligne.
- **Publication sur les stores** (plus tard, si besoin) : envelopper la PWA avec Capacitor ou une
  Trusted Web Activity, sans réécrire l’application.
- **Base de données** : SQLite en local, PostgreSQL en production. Le code n’utilise que du SQL
  portable.

Règles d’accès à connaître avant de modifier le code :

- Toutes les routes applicatives passent par `auth`, `verified` et `approved`
  (`App\Http\Middleware\EnsureAccountIsApproved`). La seule page publique est l’accueil.
- Les pages ne reçoivent jamais un modèle `User` brut d’un autre membre : tout passe par
  `App\Support\Present`, qui n’expose ni e-mail, ni téléphone, ni numéro d’inscription.
- `status` et `is_admin` ne sont pas assignables en masse : ils ne changent que par
  `Admin\VerificationController`.

## Démarrer

```bash
composer setup                       # dépendances, .env, clé, migrations, build
php artisan migrate:fresh --seed     # réseau de démonstration
php artisan storage:link             # photos et logos
composer dev                         # serveur + file d’attente + logs + vite
```

Comptes de démonstration (mot de passe `password`, modifiable via `SEED_USER_PASSWORD`) :

| Compte                      | Rôle                                             |
| --------------------------- | ------------------------------------------------ |
| `admin@shitaconnect.test`   | Administrateur (vérifications)                   |
| `salma@shitaconnect.test`   | Médecin, avec relations, invitations et messages |
| `youssef@shitaconnect.test` | Pharmacien, administre « Pharmacie Al Amal »     |
| `karim@shitaconnect.test`   | Infirmier, administre « Clinique Anfa »          |
| `mehdi@shitaconnect.test`   | Compte en attente de vérification                |

Pour nommer le premier administrateur en production :

```bash
php artisan tinker --execute="App\Models\User::where('email', 'vous@exemple.ma')->first()->forceFill(['is_admin' => true, 'status' => 'approved'])->save();"
```

## Mise en production

Voir [docs/deploiement.md](docs/deploiement.md) : Docker, PostgreSQL et Caddy, installés par `deploy/shita.sh install`.

## Réglages facultatifs

- `GOOGLE_PLACES_API_KEY` : affiche la note Google et la position des pages d’organismes (API Places, facturée par Google). Sans clé, la carte et le lien « Itinéraire » fonctionnent quand même.
- `FIREBASE_CREDENTIALS` : chemin du fichier de compte de service Firebase, pour envoyer les notifications push aux applications Android et iOS. Sans ce fichier, aucune notification push n’est envoyée et le reste fonctionne.
- Les villes et régions sont dans les tables `cities` et `regions`, remplies par la migration ; on peut y ajouter des villes sans nouvelle version.

## Qualité

```bash
composer test          # pint, phpstan, phpunit
npm run check          # lint + format
npm run types:check    # vue-tsc
```

## À faire ensuite

- Publier les applications Android et iOS (comptes Google Play et Apple Developer, projet Firebase) : voir [mobile/README.md](mobile/README.md).
- Messagerie temps réel (Laravel Reverb) à la place de l’actualisation périodique ; notifications par e-mail.
- Signalement des annonces, remplacements et demandes d’avis ; alertes d’offres.
- Arabe et anglais (les textes sont aujourd’hui en français dans les composants).
- Connexion unique avec les autres marques Shita.
