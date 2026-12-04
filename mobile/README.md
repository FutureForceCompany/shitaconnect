# ShitaConnect — applications Android et iOS

Les applications des stores sont une **coque native autour du site** (Capacitor) :
elles affichent le site en ligne, avec en plus l’icône, l’écran de démarrage,
les notifications push et un écran « hors connexion ». Toute évolution du site
est donc visible dans les applications **sans nouvelle publication** ; on ne
republie que si cette coque change.

| Dossier               | Contenu                                                |
| --------------------- | ------------------------------------------------------ |
| `www/site.json`       | L’adresse du site que l’application ouvre              |
| `www/index.html`      | L’écran affiché quand le site est injoignable          |
| `capacitor.config.ts` | Identifiant (`com.shitahealth.connect`), nom, réglages |
| `assets/`             | Sources de l’icône et de l’écran de démarrage          |
| `android/`, `ios/`    | Projets natifs, à ouvrir dans Android Studio et Xcode  |

## Avant la première publication

1. **Adresse du site** : la mettre dans `www/site.json` (en `https`), puis
   `npm install` et `npm run sync`.
2. **Identifiant** : `com.shitahealth.connect` est définitif une fois
   l’application publiée. Pour en changer, le faire avant, dans
   `capacitor.config.ts` et dans les deux projets natifs.
3. **Firebase** (notifications push, gratuit) : créer un projet sur la console
   Firebase, y ajouter une application Android et une application iOS avec
   l’identifiant ci-dessus, puis déposer
    - `google-services.json` dans `android/app/`,
    - `GoogleService-Info.plist` dans `ios/App/App/` (l’ajouter au projet dans Xcode).
4. **Côté serveur** : dans Firebase, Paramètres du projet → Comptes de
   service → « Générer une clé privée ». Déposer le fichier sur le serveur,
   hors du dossier public, et indiquer son chemin dans `.env` :
   `FIREBASE_CREDENTIALS=/chemin/vers/firebase.json`. Sans ce réglage, le site
   fonctionne normalement et n’envoie simplement aucune notification push.

## Android (Google Play)

Il faut Android Studio et un compte Google Play Console (25 $, une fois).

```bash
npm run sync
```

```bash
npm run android
```

Dans Android Studio : _Build → Generate Signed App Bundle_, créer la clé de
signature (à conserver précieusement, hors du dépôt), puis déposer le fichier
`.aab` dans la Play Console.

## iOS (App Store)

Il faut un Mac avec Xcode et un compte Apple Developer (99 $ par an).

```bash
npm run sync
```

```bash
npm run ios
```

Dans Xcode, sur la cible _App_ :

- _Signing & Capabilities_ : choisir l’équipe, puis ajouter la capacité
  **Push Notifications** ;
- dans Firebase (Paramètres → Cloud Messaging), téléverser la clé APNs créée
  sur le compte Apple Developer : c’est elle qui autorise Firebase à notifier
  les iPhone ;
- _Product → Archive_, puis envoyer vers App Store Connect.

## Ce qu’il faut savoir

- **Notifications** : invitations, réactions, mentions, candidatures, validation
  du compte… et « Nouveau message de … » (le texte du message n’est jamais
  affiché sur l’écran verrouillé). Toucher la notification ouvre la page
  concernée. Se déconnecter sur un téléphone y arrête les notifications.
- **Validation Apple** : Apple refuse parfois les applications qui ne font
  qu’afficher un site. Les notifications push et l’accès réservé aux
  professionnels vérifiés jouent en faveur de l’application ; prévoir un
  compte de démonstration déjà validé pour l’examinateur.
- **Clés d’accès (passkeys)** : elles peuvent ne pas fonctionner dans les
  applications ; le mot de passe et la double authentification fonctionnent.
- **Changer l’icône** : remplacer les images de `assets/`, puis `npm run assets`.
