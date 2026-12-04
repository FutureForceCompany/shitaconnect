# ShitaConnect — acteurs, cas d’usage et actions

Ce document liste ce que chaque acteur peut faire dans l’application, et ce
qui lui est refusé. Chaque action ci-dessous existe à l’écran et est couverte
par les tests (`tests/Feature/Connect`).

## Les cinq acteurs

| Acteur                 | Qui                                                  | Accès                                  |
| ---------------------- | ---------------------------------------------------- | -------------------------------------- |
| Visiteur               | Non connecté                                         | Page d’accueil, inscription, connexion |
| Membre en attente      | Inscrit, pas encore vérifié (ou refusé, ou suspendu) | Page d’attente uniquement              |
| Membre vérifié         | Professionnel de santé validé par l’équipe Shita     | Tout le réseau                         |
| Administrateur de page | Membre vérifié qui gère la page d’un organisme       | Réseau + gestion de sa page            |
| Administrateur Shita   | Équipe de vérification et de modération              | Réseau + administration                |

Règle de base : rien du réseau n’est public. Aucun profil, publication,
organisme ou offre n’est visible sans compte vérifié.

## 1. Visiteur

| Action                         | Résultat                                                                                             |
| ------------------------------ | ---------------------------------------------------------------------------------------------------- |
| Voir la page d’accueil         | Présentation, aucun contenu du réseau                                                                |
| S’inscrire                     | Nom, e-mail, profession, spécialité, n° d’inscription à l’ordre (sauf étudiant), ville, mot de passe |
| Confirmer son e-mail           | Lien reçu par e-mail                                                                                 |
| Se connecter                   | E-mail + mot de passe, double authentification ou clé d’accès si activées                            |
| Réinitialiser son mot de passe | Lien par e-mail                                                                                      |
| Installer l’application        | Depuis le navigateur du téléphone ou de l’ordinateur (PWA)                                           |

## 2. Membre en attente

| Action                                       | Résultat                                                                                                         |
| -------------------------------------------- | ---------------------------------------------------------------------------------------------------------------- |
| Suivre l’état de sa demande                  | En cours, refusée (avec le motif) ou compte suspendu                                                             |
| Corriger ses informations                    | Profession, spécialité, n° d’inscription, ville                                                                  |
| Joindre ou remplacer une pièce justificative | Carte professionnelle, attestation de l’Ordre ou diplôme (PDF ou photo, 5 Mo) ; possible aussi dès l’inscription |
| Renvoyer une demande refusée                 | La demande repart en file de vérification                                                                        |
| Gérer son compte                             | Mot de passe, sécurité, suppression du compte                                                                    |
| Se déconnecter                               |                                                                                                                  |

Refusé : toute page du réseau (redirection vers la page d’attente). Un compte
suspendu ne peut pas renvoyer sa demande lui-même.

## 3. Membre vérifié

### Profil

| Action                                    | Détail                                                                                                                                                                                                                                                                                      |
| ----------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Modifier son profil                       | Photo, photo de couverture, titre, à propos, spécialité, ville, téléphone                                                                                                                                                                                                                   |
| Suivre la complétion de son profil        | Pourcentage et liste des étapes restantes (photo, titre, présentation, expérience, formation, compétences…), visibles de lui seul                                                                                                                                                           |
| Afficher son statut vérifié               | Badge « Professionnel de santé vérifié » sur le profil et à côté du nom, visible de tous les membres                                                                                                                                                                                        |
| Choisir sa ville dans le référentiel      | 12 régions et leurs villes ; même liste pour les pages, offres et événements ; la recherche filtre par région ou par ville                                                                                                                                                                  |
| Gérer ses expériences                     | Ajouter, modifier, supprimer                                                                                                                                                                                                                                                                |
| Gérer ses formations                      | Ajouter, modifier, supprimer                                                                                                                                                                                                                                                                |
| Gérer ses compétences                     | Ajouter, retirer (30 au maximum)                                                                                                                                                                                                                                                            |
| Voir le profil d’un confrère              | Parcours, compétences, publications, relations en commun                                                                                                                                                                                                                                    |
| Signaler un profil                        | Faux profil, usurpation de titre, etc.                                                                                                                                                                                                                                                      |
| Bloquer un membre                         | Chacun cesse de voir le profil, les publications et les commentaires de l’autre ; plus d’invitation, de mention ni de message ; la relation est retirée ; le membre bloqué n’est pas prévenu. Liste et déblocage dans Paramètres › Membres bloqués. L’équipe Shita ne peut pas être bloquée |
| Afficher sa disponibilité                 | Remplacements, gardes, à l’écoute d’opportunités, recrute                                                                                                                                                                                                                                   |
| Recommander une compétence d’une relation | Retirable ; le nombre de recommandations s’affiche sur le profil                                                                                                                                                                                                                            |
| Voir qui a consulté son profil            | 90 derniers jours, une visite par confrère et par jour                                                                                                                                                                                                                                      |

L’e-mail, le téléphone et le n° d’inscription ne sont jamais affichés aux
autres membres.

### Réseau

| Action                                | Détail                                             |
| ------------------------------------- | -------------------------------------------------- |
| Inviter un confrère                   | Depuis son profil, la recherche ou les suggestions |
| Accepter ou refuser une invitation    |                                                    |
| Annuler une invitation envoyée        |                                                    |
| Retirer une relation                  |                                                    |
| Voir ses relations et les suggestions | Suggestions par profession et par ville            |

### Fil d’actualité

| Action                                                   | Détail                                                                                                                                                                                   |
| -------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Publier                                                  | Texte avec jusqu’à 4 images, ou un document PDF, ou un sondage ; en son nom ou au nom d’une page qu’il administre                                                                        |
| Modifier sa publication                                  | Mention « modifié » affichée                                                                                                                                                             |
| Supprimer sa publication                                 |                                                                                                                                                                                          |
| Réagir                                                   | J’aime, Bravo, Soutien, Instructif ; changer ou retirer sa réaction                                                                                                                      |
| Republier                                                | Dans son fil, avec un commentaire facultatif ; l’original reste crédité                                                                                                                  |
| Enregistrer une publication                              | Liste privée « Éléments enregistrés »                                                                                                                                                    |
| Utiliser des mots-dièse                                  | `#vaccination` devient un lien vers toutes les publications du sujet ; des sujets sont proposés pendant la saisie                                                                        |
| Suivre un mot-dièse                                      | Les publications du sujet entrent dans « Mon réseau » ; liste des sujets suivis dans les encarts                                                                                         |
| Mentionner un confrère                                   | `@` propose des membres vérifiés (relations d’abord) ; le membre mentionné est notifié et son nom mène à son profil. Dans un groupe, seuls les membres du groupe peuvent être mentionnés |
| Créer un sondage                                         | 2 à 4 options, durée de 1 jour à 2 semaines ; les résultats s’affichent après avoir voté ou à la clôture ; le vote peut être changé tant que le sondage est ouvert                       |
| Joindre un document                                      | Un PDF de 10 Mo au plus, ouvert dans un nouvel onglet                                                                                                                                    |
| Commenter avec une image ou une mention                  | Une image par commentaire ou réponse                                                                                                                                                     |
| Commenter, supprimer son commentaire                     | Supprimer un commentaire retire aussi ses réponses                                                                                                                                       |
| Répondre à un commentaire                                | Un seul niveau : répondre à une réponse prolonge le même fil                                                                                                                             |
| Aimer un commentaire ou une réponse                      |                                                                                                                                                                                          |
| Partager le lien d’une publication                       | Le lien ne s’ouvre que pour un membre vérifié                                                                                                                                            |
| Signaler une publication ou un commentaire               | Signalement confidentiel                                                                                                                                                                 |
| Basculer entre « Mon réseau » et « Toute la communauté » |                                                                                                                                                                                          |

Autour du fil, des encarts donnent accès au reste : carte de profil (relations,
vues du profil, publications), raccourcis (éléments enregistrés, candidatures,
organismes), confrères à connaître, organismes à suivre, sujets du moment et
offres récentes. Sur téléphone, seuls le fil et la barre d’onglets s’affichent.

### Organismes

| Action                              | Détail                                                                                                                                                    |
| ----------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Parcourir et filtrer les organismes | Par type, par nom ou par ville                                                                                                                            |
| Suivre / ne plus suivre une page    | Ses publications arrivent dans le fil                                                                                                                     |
| Demander la création d’une page     | Soumise à validation par l’équipe Shita                                                                                                                   |
| Créer la page de son cabinet        | Type « Cabinet » ; raccourci « Mes pages » dans le fil ; la page apparaît sur le profil de ses administrateurs                                            |
| Situer et appeler un établissement  | Repère sur la carte, bouton « Appeler », « Itinéraire » vers Google Maps, horaires ; note et nombre d’avis Google si une clé Google Places est configurée |

### Groupes

| Action                                          | Détail                                                                      |
| ----------------------------------------------- | --------------------------------------------------------------------------- |
| Parcourir et rechercher les groupes             | Nom, description, nombre de membres                                         |
| Créer un groupe                                 | Ouvert (entrée immédiate) ou sur demande (validation par un administrateur) |
| Rejoindre un groupe, ou demander à le rejoindre | La demande peut être annulée                                                |
| Publier, réagir et commenter dans un groupe     | Les publications apparaissent aussi dans le fil des membres du groupe       |
| Créer un événement réservé au groupe            |                                                                             |
| Quitter un groupe                               | Le dernier membre qui part ferme le groupe                                  |

Ce qui se dit dans un groupe y reste : ses publications, sa liste de membres et
ses événements ne sont jamais visibles d’un non-membre (fil, sujets, profils,
recherche, lien direct), et une publication de groupe ne peut pas être
republiée.

L’administrateur d’un groupe peut en plus : modifier le groupe et ses règles,
accepter ou refuser les demandes, retirer un membre, nommer ou retirer un
administrateur, supprimer le groupe. Un groupe garde toujours au moins un
administrateur.

### Événements

| Action                               | Détail                                                                                                                                   |
| ------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------- |
| Parcourir les événements             | À venir, mes événements, passés ; filtre par ville                                                                                       |
| Créer un événement                   | En présentiel (lieu obligatoire) ou en ligne (lien obligatoire) ; en son nom, au nom d’une page qu’il administre, ou réservé à un groupe |
| Participer, annuler sa participation | L’organisateur est prévenu                                                                                                               |
| Voir les participants                |                                                                                                                                          |
| Modifier ou annuler son événement    | L’annulation prévient les participants et est définitive                                                                                 |

Le lien de connexion d’un événement en ligne n’est transmis qu’aux inscrits.

### Offres et remplacements

| Action                          | Détail                                  |
| ------------------------------- | --------------------------------------- |
| Parcourir et filtrer les offres | Profession, type de contrat, ville      |
| Postuler                        | Message facultatif, profil joint        |
| Retirer sa candidature          |                                         |
| Enregistrer une offre           | Retrouvée dans « Éléments enregistrés » |
| Suivre ses candidatures         | Page « Mes candidatures »               |

### Entraide entre professionnels

ShitaConnect ne gère aucun dossier patient : ces services relient des professionnels entre eux.

| Action                                   | Détail                                                                                                                            |
| ---------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| Demander un avis à des confrères         | Adressé à une profession, éventuellement une spécialité ; l’auteur certifie que la demande ne contient aucune donnée identifiante |
| Répondre à une demande d’avis            | Réservé aux membres de la profession visée ; chaque réponse n’est lue que par l’auteur de la demande                              |
| Clore ou supprimer sa demande            |                                                                                                                                   |
| Proposer un remplacement ou une garde    | Les membres « disponibles » de la même profession et de la même région sont prévenus                                              |
| Se proposer pour un remplacement         | Message facultatif ; retirable                                                                                                    |
| Marquer un remplacement comme pourvu     | Par son auteur                                                                                                                    |
| Déposer une petite annonce               | Matériel, locaux, cession, autre ; photo, prix, ville, téléphone                                                                  |
| Modifier, clore ou supprimer son annonce |                                                                                                                                   |
| Consulter l’annuaire sur la carte        | Filtres par type, région, ville, « de garde »                                                                                     |
| Afficher sa carte de visite              | Code QR menant au profil ; imprimable                                                                                             |
| Obtenir une attestation de participation | Après confirmation de la présence par l’organisateur ; listée dans « Formations suivies » du profil                               |

### Messagerie et notifications

| Action                                      | Détail                                                                                        |
| ------------------------------------------- | --------------------------------------------------------------------------------------------- |
| Écrire à une relation                       | Conversation privée à deux                                                                    |
| Lire et répondre                            | Compteur de non-lus, actualisation automatique                                                |
| Consulter ses notifications                 | Invitations, mentions J’aime, commentaires, candidatures, messages, décisions de vérification |
| Marquer toutes les notifications comme lues |                                                                                               |

Refusé : écrire à un membre qui n’est pas une relation.

### Recherche

Une seule recherche couvre les membres, les organismes, les offres et les
publications, avec un filtre par profession.

### Compte

Modifier nom et e-mail, changer de mot de passe, activer la double
authentification ou une clé d’accès, choisir le thème clair ou sombre,
supprimer son compte.

## 4. Administrateur de page

En plus de tout ce que fait un membre vérifié :

| Action                                            | Détail                                                  |
| ------------------------------------------------- | ------------------------------------------------------- |
| Modifier la page                                  | Logo, description, adresse, site, téléphone             |
| Publier au nom de la page                         |                                                         |
| Ajouter un administrateur                         | Uniquement parmi ses relations                          |
| Retirer un administrateur                         | Jamais le dernier                                       |
| Publier une offre                                 | Seulement si la page est validée                        |
| Modifier, clôturer, rouvrir une offre             |                                                         |
| Consulter les candidatures reçues                 | Profil et message de chaque candidat                    |
| Suivre les offres de ses pages                    | Page « Mes candidatures » → offres de mes organismes    |
| Signaler sa page « de garde » jusqu’à une date    | Pastille verte dans l’annuaire                          |
| Ajouter un lien de prise de rendez-vous           | Bouton « Prendre rendez-vous » sur la page (lien https) |
| Confirmer la présence des inscrits à un événement | Par l’organisateur ; ouvre droit à l’attestation        |

Refusé : postuler à l’offre de sa propre page ; voir les candidatures d’une
autre page.

## 5. Administrateur Shita

| Action                                  | Détail                                                                                                                              |
| --------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| Valider une demande d’adhésion          | Après contrôle du n° d’inscription et de la pièce justificative, lisible par les seuls administrateurs et supprimée à la validation |
| Refuser une demande                     | Motif obligatoire, communiqué au demandeur                                                                                          |
| Valider ou refuser une page d’organisme |                                                                                                                                     |
| Chercher un membre                      | Par nom, e-mail, n° d’inscription, statut                                                                                           |
| Suspendre un membre                     | Motif obligatoire ; accès coupé immédiatement                                                                                       |
| Rétablir l’accès                        | Membre suspendu ou refusé                                                                                                           |
| Traiter un signalement                  | Classer sans suite, supprimer le contenu, ou suspendre l’auteur                                                                     |

Un administrateur ne peut pas être suspendu depuis l’interface. Le statut
d’administrateur se donne en base de données, jamais depuis un formulaire.

## Ce qui n’existe pas encore

| Manque                                                              | Conséquence aujourd’hui                                                                     |
| ------------------------------------------------------------------- | ------------------------------------------------------------------------------------------- |
| Recommandations écrites, section « Sélection » du profil            |                                                                                             |
| Articles longs et vidéos dans une publication                       | Texte, images, PDF et sondage uniquement                                                    |
| Abonnés d’un membre (suivre sans être en relation)                  | Seules les relations existent                                                               |
| Alertes d’offres                                                    |                                                                                             |
| Notifications par e-mail ; notifications push sur le site et la PWA | Les notifications push n’existent que dans les applications Android et iOS                  |
| Messagerie en temps réel, pièces jointes, groupes                   | Actualisation toutes les 8 secondes, texte seul                                             |
| Arabe et anglais                                                    | Interface en français uniquement                                                            |
| Signalement des annonces, remplacements et demandes d’avis          | Seules les publications et commentaires se signalent                                        |
| Connexion unique avec les autres services Shita                     | Compte ShitaConnect séparé ; seul un lien de prise de rendez-vous relie une page à Shitadoc |
