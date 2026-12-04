<?php

namespace App\Support\Demo;

/**
 * Wording and names used by the demonstration network. Everything is invented:
 * no real person, establishment or patient is described here.
 */
class DemoContent
{
    public const FEMALE_NAMES = [
        'Salma', 'Nadia', 'Hind', 'Sara', 'Imane', 'Khadija', 'Fatima Zahra', 'Meryem', 'Zineb', 'Houda', 'Asmae', 'Ghita',
        'Kenza', 'Loubna', 'Naima', 'Rajae', 'Samira', 'Soukaina', 'Wafae', 'Yasmine', 'Amina', 'Btissam', 'Chaimae', 'Dounia',
        'Hajar', 'Ikram', 'Jihane', 'Lamia', 'Majda', 'Nisrine', 'Oumaima', 'Rim', 'Sanae', 'Siham', 'Hanane', 'Karima',
        'Latifa', 'Mouna', 'Nawal', 'Safae',
    ];

    public const MALE_NAMES = [
        'Youssef', 'Karim', 'Omar', 'Mehdi', 'Amine', 'Anas', 'Ayoub', 'Badr', 'Driss', 'Hamza', 'Hicham', 'Ismail',
        'Jalal', 'Khalid', 'Marouane', 'Mohamed', 'Mounir', 'Nabil', 'Othmane', 'Rachid', 'Reda', 'Saad', 'Samir', 'Tarik',
        'Walid', 'Yassine', 'Zakaria', 'Abdellah', 'Adil', 'Aziz', 'Fouad', 'Hassan', 'Ilyas', 'Mustapha', 'Noureddine', 'Soufiane',
        'Taha', 'Younes', 'Zouhair', 'Bilal',
    ];

    public const LAST_NAMES = [
        'Bennani', 'El Amrani', 'Tazi', 'Idrissi', 'Chraibi', 'Lahlou', 'Alaoui', 'Berrada', 'Benjelloun', 'El Fassi', 'Bennis', 'Sqalli',
        'Kettani', 'Lazrak', 'Belkadi', 'Ouazzani', 'Filali', 'Naciri', 'El Mansouri', 'Benkirane', 'Guessous', 'Hajji', 'Cherkaoui', 'Mernissi',
        'Slaoui', 'Benslimane', 'Zniber', 'Amrani', 'Boutaleb', 'El Khattabi', 'Ait Lahcen', 'Oukacha', 'Bouzidi', 'Rami', 'Skalli', 'Tahiri',
        'El Idrissi', 'Bakkali', 'Daoudi', 'Ennaji', 'Fikri', 'Ghazali', 'Hamdaoui', 'Jabri', 'Kabbaj', 'Lamrani', 'Mouline', 'Nejjar',
        'Ouali', 'Rahmouni', 'Sabri', 'Touzani', 'Yacoubi', 'Zerouali', 'Belhaj', 'Chaoui', 'Derkaoui', 'El Ouafi', 'Benmoussa', 'Laraki',
    ];

    /** Cities weighted by repetition: the large ones host most of the network. */
    public const CITIES = [
        'Casablanca', 'Casablanca', 'Casablanca', 'Casablanca', 'Casablanca', 'Rabat', 'Rabat', 'Rabat', 'Marrakech', 'Marrakech',
        'Tanger', 'Tanger', 'Fès', 'Fès', 'Agadir', 'Agadir', 'Meknès', 'Oujda', 'Kénitra', 'Tétouan', 'Salé', 'Mohammedia',
        'El Jadida', 'Béni Mellal', 'Safi', 'Nador', 'Témara', 'Settat', 'Khouribga', 'Essaouira', 'Laâyoune', 'Errachidia',
    ];

    /**
     * Profession => [weight, specialties, job titles].
     *
     * @var array<string, array{0: int, 1: list<string>, 2: list<string>}>
     */
    public const PROFESSIONS = [
        'doctor' => [34, [
            'Médecine générale', 'Cardiologie', 'Dermatologie', 'Pédiatrie', 'Gynécologie-obstétrique', 'Ophtalmologie', 'ORL',
            'Radiologie', 'Anesthésie-réanimation', 'Chirurgie générale', 'Endocrinologie', 'Gastro-entérologie', 'Neurologie',
            'Psychiatrie', 'Pneumologie', 'Rhumatologie', 'Néphrologie', 'Urologie', 'Médecine d’urgence', 'Oncologie médicale',
            'Médecine interne', 'Traumatologie-orthopédie', 'Médecine du travail', 'Médecine du sport',
        ], ['Médecin libéral', 'Praticien hospitalier', 'Médecin spécialiste', 'Chef de service', 'Médecin résident', 'Professeur assistant']],
        'dentist' => [9, ['Omnipratique', 'Orthodontie', 'Parodontologie', 'Implantologie', 'Pédodontie', 'Endodontie', 'Chirurgie orale'],
            ['Chirurgien-dentiste', 'Orthodontiste', 'Dentiste associé', 'Dentiste collaborateur']],
        'pharmacist' => [13, ['Officine', 'Pharmacie hospitalière', 'Industrie pharmaceutique', 'Répartition', 'Pharmacie clinique', 'Affaires réglementaires'],
            ['Pharmacien titulaire', 'Pharmacien adjoint', 'Pharmacien hospitalier', 'Pharmacien responsable', 'Délégué pharmaceutique']],
        'biologist' => [5, ['Biologie médicale', 'Hématologie biologique', 'Microbiologie', 'Biochimie', 'Anatomie pathologique', 'Génétique'],
            ['Biologiste responsable', 'Biologiste médical', 'Directeur de laboratoire']],
        'nurse' => [14, ['Soins généraux', 'Anesthésie-réanimation', 'Bloc opératoire', 'Urgences', 'Pédiatrie', 'Dialyse', 'Soins à domicile', 'Santé mentale'],
            ['Infirmier polyvalent', 'Infirmier de bloc', 'Infirmier anesthésiste', 'Cadre de santé', 'Infirmier libéral']],
        'midwife' => [4, ['Salle de naissance', 'Suivi de grossesse', 'Préparation à la naissance'], ['Sage-femme', 'Sage-femme libérale', 'Sage-femme coordinatrice']],
        'physiotherapist' => [6, ['Rééducation fonctionnelle', 'Kinésithérapie du sport', 'Kinésithérapie respiratoire', 'Neurologie', 'Pédiatrie'],
            ['Kinésithérapeute', 'Kinésithérapeute libéral', 'Responsable de plateau technique']],
        'optician' => [2, ['Optique-lunetterie', 'Contactologie', 'Basse vision'], ['Opticien', 'Opticien responsable de magasin']],
        'psychologist' => [3, ['Psychologie clinique', 'Neuropsychologie', 'Psychologie de l’enfant', 'Psychologie du travail'], ['Psychologue clinicien', 'Neuropsychologue']],
        'dietitian' => [2, ['Nutrition clinique', 'Nutrition du sport', 'Diabétologie'], ['Diététicien nutritionniste', 'Diététicien libéral']],
        'technician' => [3, ['Imagerie médicale', 'Laboratoire', 'Biomédical', 'Préparation en pharmacie'], ['Technicien de radiologie', 'Technicien de laboratoire', 'Ingénieur biomédical', 'Préparateur en pharmacie']],
        'manager' => [3, ['Direction d’établissement', 'Qualité et gestion des risques', 'Ressources humaines', 'Achats hospitaliers'], ['Directeur de clinique', 'Responsable qualité', 'Responsable des achats', 'Directeur des soins']],
        'student' => [6, ['Médecine, 5ᵉ année', 'Médecine, 6ᵉ année', 'Internat', 'Pharmacie, 5ᵉ année', 'Médecine dentaire, 4ᵉ année', 'Soins infirmiers, 3ᵉ année'],
            ['Externe', 'Interne', 'Étudiant en pharmacie', 'Étudiant en médecine dentaire', 'Élève infirmier']],
    ];

    /**
     * Organisations: [name pattern, type, description]. "{city}" is replaced.
     *
     * @var list<array{0: string, 1: string, 2: string}>
     */
    public const ORGANIZATIONS = [
        ['CHU {city}', 'hospital', 'Centre hospitalier universitaire : soins de recours, enseignement et recherche clinique.'],
        ['Hôpital régional de {city}', 'hospital', 'Hôpital public régional, urgences 24 h/24 et plateau technique complet.'],
        ['Clinique Al Azhar {city}', 'clinic', 'Clinique pluridisciplinaire : chirurgie, maternité, réanimation et imagerie.'],
        ['Clinique du Littoral {city}', 'clinic', 'Clinique privée, bloc opératoire de huit salles et unité de soins intensifs.'],
        ['Polyclinique Atlas {city}', 'clinic', 'Polyclinique conventionnée : cardiologie interventionnelle, orthopédie, oncologie.'],
        ['Centre médical Ibn Sina {city}', 'practice', 'Cabinet de groupe : médecine générale, pédiatrie, gynécologie et cardiologie.'],
        ['Cabinet dentaire Sourire {city}', 'practice', 'Soins dentaires, orthodontie et implantologie. Sur rendez-vous.'],
        ['Centre de kinésithérapie Mouvement {city}', 'practice', 'Rééducation fonctionnelle, kinésithérapie du sport et balnéothérapie.'],
        ['Pharmacie Centrale {city}', 'pharmacy', 'Pharmacie d’officine, conseil, orthopédie et préparations magistrales.'],
        ['Pharmacie Al Amal {city}', 'pharmacy', 'Officine de quartier, suivi des patients chroniques et matériel médical.'],
        ['Pharmacie de la Gare {city}', 'pharmacy', 'Officine ouverte en continu, dermo-cosmétique et nutrition.'],
        ['Laboratoire Atlas {city}', 'laboratory', 'Laboratoire d’analyses de biologie médicale accrédité, prélèvements à domicile.'],
        ['Laboratoire BioSanté {city}', 'laboratory', 'Biologie médicale, biologie moléculaire et anatomie pathologique.'],
        ['Centre d’imagerie Radius {city}', 'imaging', 'IRM, scanner, échographie, mammographie et radiologie interventionnelle.'],
        ['Centre de radiologie Al Farabi {city}', 'imaging', 'Imagerie médicale et sénologie, comptes rendus sous 24 h.'],
        ['Faculté de médecine et de pharmacie de {city}', 'university', 'Formation initiale et continue des médecins et pharmaciens, laboratoires de recherche.'],
        ['Institut supérieur des professions infirmières de {city}', 'university', 'Formation des infirmiers, sages-femmes et techniciens de santé.'],
        ['Conseil régional de l’Ordre des médecins — {city}', 'professional_body', 'Inscription au tableau, déontologie et accompagnement des médecins de la région.'],
        ['Syndicat des pharmaciens de {city}', 'professional_body', 'Défense de la profession, gardes et formation continue des pharmaciens d’officine.'],
        ['Association des jeunes médecins de {city}', 'association', 'Entraide, formation et représentation des internes et jeunes installés.'],
        ['Société marocaine de dermatologie', 'association', 'Société savante : congrès annuel, recommandations et formation continue.'],
        ['Association Cœur & Santé {city}', 'association', 'Prévention cardiovasculaire et éducation thérapeutique.'],
        ['Laboratoires Pharma Maghreb', 'pharma_company', 'Laboratoire pharmaceutique : génériques, cardiologie et diabétologie.'],
        ['NovaMed Maroc', 'pharma_company', 'Dispositifs médicaux et consommables pour blocs opératoires et réanimation.'],
        ['MediTech Équipements', 'pharma_company', 'Imagerie, échographes, mobilier médical et maintenance biomédicale.'],
        ['Dental Pro Distribution', 'wholesaler', 'Fournitures et équipements dentaires, livraison dans tout le Royaume.'],
        ['Répartition Pharma Sud', 'wholesaler', 'Grossiste-répartiteur : deux livraisons par jour aux officines.'],
        ['Direction régionale de la santé — {city}', 'public_body', 'Pilotage de l’offre de soins et des programmes de santé publique de la région.'],
        ['Mutuelle Santé Solidaire', 'insurer', 'Organisme de couverture médicale complémentaire, tiers payant et conventionnement.'],
        ['Assurances Al Wifaq Santé', 'insurer', 'Assurance maladie complémentaire pour particuliers et entreprises.'],
    ];

    public const OPENINGS = [
        '', '', '', 'Retour d’expérience : ', 'Petite réflexion du jour. ', 'Question aux confrères : ', 'À partager dans vos équipes. ',
        'Bonne nouvelle : ', 'Pour information. ', 'Constat de terrain : ', 'Point d’étape. ', 'Bonjour à tous. ',
    ];

    /**
     * Topic => [hashtags, sentences].
     *
     * @var array<string, array{0: list<string>, 1: list<string>}>
     */
    public const TOPICS = [
        'formation' => [['formation', 'DPC', 'congrès'], [
            'Je reviens de deux jours de congrès : des sessions très concrètes sur les nouvelles recommandations, je partage mes notes avec celles et ceux que cela intéresse.',
            'Nous ouvrons les inscriptions pour notre prochaine journée de formation continue. Places limitées, ateliers pratiques en petits groupes.',
            'Quelle formation continue vous a vraiment servi cette année ? Je prépare mon programme pour le semestre prochain.',
            'Atelier de simulation hier soir : rien ne remplace la pratique sur mannequin pour garder les bons réflexes.',
            'Le replay du webinaire de la semaine dernière est disponible. Merci aux 180 participants pour la qualité des questions.',
            'Je cherche un diplôme universitaire sérieux en échographie, compatible avec une activité libérale. Vos retours ?',
        ]],
        'organisation' => [['organisation', 'cabinet', 'qualité'], [
            'Nous avons réorganisé l’accueil du cabinet : créneaux dédiés aux urgences du jour, et l’attente a nettement baissé.',
            'Après trois mois de prise de rendez-vous en ligne, moins d’appels au secrétariat et moins de rendez-vous non honorés.',
            'Comment gérez-vous les rendez-vous non honorés ? Nous testons un rappel par SMS la veille.',
            'Démarche qualité lancée dans le service : première revue de morbi-mortalité la semaine prochaine.',
            'Le passage au dossier informatisé demande un vrai effort au début, mais la coordination entre confrères y gagne beaucoup.',
            'Nous cherchons à mutualiser un secrétariat entre trois cabinets voisins. Quelqu’un a-t-il déjà tenté l’expérience ?',
        ]],
        'officine' => [['officine', 'pharmacie', 'ruptures'], [
            'Nouvelle tension d’approvisionnement cette semaine sur plusieurs références courantes. Comment vous organisez-vous avec vos grossistes ?',
            'Le planning des gardes du trimestre est publié. Pensez à vérifier vos dates et à signaler tout échange.',
            'Entretien pharmaceutique : nous avons formé toute l’équipe à l’accompagnement des patients sous anticoagulants.',
            'Rappel utile : contrôlez régulièrement la température de vos enceintes réfrigérées, surtout avec les coupures de courant.',
            'Nous réaménageons l’espace de confidentialité de l’officine. Preneur de vos plans et retours d’expérience.',
        ]],
        'prevention' => [['prévention', 'vaccination', 'santépublique'], [
            'La campagne de vaccination antigrippale a démarré. Vérifiez vos stocks et la chaîne du froid.',
            'Journée de dépistage gratuite organisée samedi avec l’association du quartier : nous cherchons des volontaires.',
            'Octobre rose : nous avons doublé les créneaux de mammographie ce mois-ci.',
            'Éducation thérapeutique : nos ateliers pour les personnes diabétiques reprennent, n’hésitez pas à orienter.',
            'Sensibilisation à l’antibiorésistance : une affiche simple en salle d’attente déclenche beaucoup de questions utiles.',
            'Semaine de prévention bucco-dentaire dans les écoles : trois classes visitées ce matin, un vrai plaisir.',
        ]],
        'carriere' => [['carrière', 'installation', 'recrutement'], [
            'Je viens de m’installer en libéral après huit ans à l’hôpital. Merci à tous ceux qui m’ont conseillé ces derniers mois.',
            'Nous recrutons pour renforcer l’équipe : n’hésitez pas à me contacter directement ou à partager autour de vous.',
            'Heureuse d’annoncer que je rejoins une nouvelle équipe ce mois-ci. Hâte de commencer !',
            'Quels conseils donneriez-vous à un jeune diplômé qui hésite entre l’hôpital et l’installation ?',
            'Fin de résidanat validée. Cinq années intenses, et beaucoup de reconnaissance envers mes maîtres de stage.',
            'Je cherche un associé pour un cabinet de groupe en centre-ville. Locaux neufs, plateau technique partagé.',
        ]],
        'equipement' => [['équipement', 'innovation', 'numérique'], [
            'Nous venons d’installer un nouvel échographe : la qualité d’image change vraiment le confort d’examen.',
            'Télé-expertise : premiers avis rendus à distance ce mois-ci, avec des délais divisés par trois.',
            'Qui utilise une solution de dictée vocale pour ses comptes rendus ? Est-ce fiable avec le vocabulaire médical ?',
            'Maintenance biomédicale : pensez à planifier les contrôles qualité annuels de vos équipements.',
            'Nous testons la stérilisation avec traçabilité numérique des cycles. Premier bilan très positif.',
            'Retour très positif sur l’empreinte optique au cabinet : moins de reprises et des patients plus à l’aise.',
        ]],
        'urgences' => [['urgences', 'garde', 'réanimation'], [
            'Nuit de garde chargée. Merci à toute l’équipe pour le sang-froid et l’entraide.',
            'Nous mettons à jour notre protocole d’accueil des urgences vitales. Preneurs de vos procédures pour comparer.',
            'Formation aux gestes d’urgence pour tout le personnel non soignant de la clinique : indispensable.',
            'Le chariot d’urgence est vérifié chaque lundi par un binôme différent : simple et efficace.',
        ]],
        'recherche' => [['recherche', 'publication', 'recommandations'], [
            'Notre étude multicentrique vient d’être acceptée pour publication. Bravo à toute l’équipe.',
            'Nouvelles recommandations publiées ce mois-ci : un résumé en une page serait utile, qui s’y colle avec moi ?',
            'Nous cherchons des centres partenaires pour un registre national. Contactez-moi si votre service est intéressé.',
            'Thèse soutenue hier ! Merci à mon directeur et au jury pour leurs remarques exigeantes et bienveillantes.',
            'Club de lecture d’articles : prochaine séance jeudi soir en visio, ouverte à tous.',
        ]],
        'entraide' => [['entraide', 'confraternité', 'réseau'], [
            'Merci aux confrères qui ont répondu si vite à ma demande d’avis la semaine dernière. C’est exactement à cela que sert ce réseau.',
            'Je cherche un correspondant pour mes patients qui déménagent dans le Nord. Des recommandations ?',
            'Nous accueillons deux stagiaires ce semestre. Transmettre fait partie du métier.',
            'Prenez soin de vous aussi : l’épuisement professionnel nous concerne tous, parlons-en entre nous.',
            'Bienvenue aux nouveaux membres vérifiés cette semaine. N’hésitez pas à vous présenter.',
        ]],
        'reglementation' => [['réglementation', 'profession', 'AMO'], [
            'Point sur la généralisation de la couverture médicale : quels changements concrets voyez-vous dans vos cabinets ?',
            'Réunion du conseil régional hier : compte rendu à venir sur les nouvelles règles de publicité et de communication.',
            'Nouvelle nomenclature : quelqu’un a-t-il une synthèse claire des actes concernés dans notre spécialité ?',
            'Conventionnement et tiers payant : les délais de remboursement s’améliorent nettement de notre côté.',
        ]],
    ];

    public const CLOSINGS = [
        '', '', '', ' Qu’en pensez-vous ?', ' Vos retours sont les bienvenus.', ' Merci d’avance pour vos conseils.',
        ' N’hésitez pas à partager.', ' Contactez-moi en message privé pour en parler.', ' Bonne journée à tous.',
    ];

    public const COMMENTS = [
        'Merci pour ce partage, très utile.', 'Même constat de notre côté.', 'Bravo à toute l’équipe !', 'Intéressant, je veux bien le détail en message privé.',
        'Nous avons fait la même chose l’an dernier, résultat très positif.', 'Félicitations, bien mérité.', 'Je partage avec mon équipe dès demain.',
        'Tout à fait d’accord. La coordination fait toute la différence.', 'Avez-vous un document à diffuser ?', 'Merci, je note la date.',
        'Très bonne initiative.', 'Chez nous, c’est surtout le manque de temps qui bloque.', 'Je suis preneur aussi.', 'Belle réussite, bravo.',
        'Question naïve : combien de temps a pris la mise en place ?', 'On en parlait justement hier en réunion de service.',
        'Merci pour le rappel, toujours bon à relire.', 'Je confirme, la formation valait vraiment le déplacement.', 'Bon courage pour la suite !',
        'Je peux vous mettre en relation avec un confrère qui l’a déjà fait.', 'Excellente nouvelle pour la région.', 'À quand une session à Agadir ?',
        'Nous sommes intéressés pour participer.', 'Sujet essentiel, merci de l’aborder.',
    ];

    public const REPLIES = [
        'Merci beaucoup !', 'Avec plaisir, je vous écris.', 'Environ trois mois, en avançant par étapes.', 'Bonne idée, je regarde ce que nous pouvons organiser.',
        'Oui, je vous l’envoie en message privé.', 'Merci pour votre retour.', 'Exactement.',
    ];

    public const REPOST_NOTES = [
        'À lire.', 'À faire circuler dans vos équipes.', 'Très juste.', 'Je recommande.', 'Utile pour tous les confrères de la région.', '',
    ];

    /** @var list<array{0: string, 1: list<string>, 2: string}> */
    public const POLLS = [
        ['Garde de nuit : quelle durée vous paraît la plus tenable ?', ['12 heures', '18 heures', '24 heures'], 'organisation'],
        ['Prenez-vous vos rendez-vous en ligne ?', ['Oui, exclusivement', 'En ligne et par téléphone', 'Téléphone seulement'], 'cabinet'],
        ['Combien d’heures de formation continue suivez-vous par an ?', ['Moins de 10 h', '10 à 30 h', 'Plus de 30 h'], 'formation'],
        ['Quel format préférez-vous pour vous former ?', ['Congrès sur place', 'Webinaire en direct', 'Replay à la demande', 'Atelier pratique'], 'formation'],
        ['Avez-vous déjà pratiqué la télé-expertise ?', ['Régulièrement', 'Quelques fois', 'Jamais, mais intéressé', 'Pas pour moi'], 'numérique'],
        ['Votre principal frein à l’installation en libéral ?', ['L’investissement', 'Les démarches', 'Trouver un local', 'Travailler seul'], 'installation'],
        ['Dossier patient : où en êtes-vous ?', ['Tout informatisé', 'Mixte', 'Encore papier'], 'numérique'],
        ['Ruptures de stock : votre fréquence cette année ?', ['Chaque semaine', 'Chaque mois', 'Rarement'], 'officine'],
    ];

    /** @var list<array{0: string, 1: string, 2: string, 3: string}> */
    public const GROUPS = [
        ['Dermatologie — cas cliniques', 'closed', 'Échanges entre praticiens autour de cas cliniques de dermatologie, sans aucune donnée identifiante.', 'dermatologie'],
        ['Pharmaciens d’officine', 'open', 'Ruptures, dispensation, organisation de l’officine : l’entraide entre titulaires et adjoints.', 'officine'],
        ['Cardiologie Maroc', 'open', 'Actualités, recommandations et formation continue en cardiologie.', 'cardiologie'],
        ['Infirmiers de bloc et de réanimation', 'open', 'Pratiques, protocoles et vie d’équipe au bloc et en réanimation.', 'bloc'],
        ['Jeunes installés', 'open', 'S’installer en libéral : démarches, locaux, financement et premiers mois d’activité.', 'installation'],
        ['Biologie médicale et qualité', 'closed', 'Accréditation, contrôle qualité et organisation des laboratoires.', 'biologie'],
        ['Internes et étudiants en santé', 'open', 'Stages, gardes, concours et entraide entre étudiants.', 'étudiants'],
        ['Chirurgiens-dentistes', 'open', 'Cas, matériel, gestion du cabinet dentaire et formation continue.', 'dentaire'],
        ['Santé numérique et télémédecine', 'open', 'Outils numériques, télé-expertise et dossier patient partagé.', 'numérique'],
        ['Urgences et premiers secours', 'open', 'Protocoles, retours de garde et formation aux gestes d’urgence.', 'urgences'],
        ['Kinésithérapeutes du Maroc', 'open', 'Rééducation, bilans et organisation du cabinet de kinésithérapie.', 'kiné'],
        ['Directeurs et cadres de santé', 'closed', 'Pilotage d’établissement, qualité, ressources humaines et achats.', 'management'],
        ['Pédiatrie et néonatologie', 'open', 'Échanges entre pédiatres, sages-femmes et infirmiers de pédiatrie.', 'pédiatrie'],
        ['Fournisseurs et équipements médicaux', 'open', 'Nouveautés, maintenance et retours d’expérience sur les équipements.', 'équipement'],
    ];

    /**
     * Title, description, format, training hours.
     *
     * @var list<array{0: string, 1: string, 2: string, 3: float|null}>
     */
    public const EVENTS = [
        ['Journée de formation aux gestes d’urgence', "Ateliers pratiques encadrés par l’équipe d’anesthésie-réanimation.\nOuvert à tous les soignants, places limitées.", 'in_person', 7.0],
        ['Webinaire : dermatoscopie digitale en pratique', 'Retour d’expérience et discussion de cas. Questions en direct.', 'online', 1.5],
        ['Congrès régional de cardiologie', "Deux jours de sessions plénières et d’ateliers.\nProgramme complet et inscription en ligne.", 'in_person', 12.0],
        ['Atelier : gestion des voies aériennes', 'Atelier pratique sur mannequin, groupes de huit participants.', 'in_person', 4.0],
        ['Soirée d’échanges : s’installer en libéral', 'Témoignages de jeunes installés, d’un expert-comptable et d’un banquier.', 'in_person', null],
        ['Webinaire : antibiothérapie en ville, les bons réflexes', 'Mise au point sur les recommandations et cas pratiques.', 'online', 1.5],
        ['Journée de la pharmacie d’officine', "Conférences, stands et ateliers.\nThème de l’année : l’accompagnement des patients chroniques.", 'in_person', 6.0],
        ['Formation : accréditation du laboratoire, par où commencer', 'Méthode, documents et retours d’expérience de trois laboratoires accrédités.', 'in_person', 7.0],
        ['Webinaire : prévention de l’épuisement professionnel', 'Repérer les signes, en parler et s’organiser. Animé par une psychologue du travail.', 'online', 1.0],
        ['Atelier d’échographie pour médecins généralistes', 'Initiation pratique, trois postes d’échographie, encadrement par deux radiologues.', 'in_person', 8.0],
        ['Rencontre fournisseurs : nouveautés en imagerie', 'Démonstrations et échanges avec les équipes techniques.', 'in_person', null],
        ['Webinaire : diabète et ramadan', 'Adaptation des traitements et conseils aux patients, cas pratiques.', 'online', 1.5],
        ['Journées dentaires du Nord', 'Conférences cliniques, travaux pratiques et exposition de matériel.', 'in_person', 10.0],
        ['Atelier : annoncer une mauvaise nouvelle', 'Jeux de rôle encadrés par des formateurs en communication soignant-patient.', 'in_person', 3.5],
        ['Webinaire : cybersécurité au cabinet', 'Mots de passe, sauvegardes, messagerie : les gestes simples qui protègent vos données.', 'online', 1.0],
        ['Semaine de dépistage du diabète', 'Dépistage gratuit en partenariat avec les associations de quartier. Volontaires bienvenus.', 'in_person', null],
        ['Formation aux soins de plaies complexes', 'Pansements, thérapie par pression négative et coordination ville-hôpital.', 'in_person', 7.0],
        ['Table ronde : attractivité des métiers du soin', 'Directeurs, cadres et représentants des professionnels échangent sur le recrutement et la fidélisation.', 'in_person', null],
    ];

    /**
     * Title, contract, profession, description.
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string}>
     */
    public const JOBS = [
        ['Infirmier(ère) de bloc opératoire', 'permanent', 'nurse', "Nous recrutons un(e) infirmier(ère) de bloc opératoire.\n\n- 2 ans d’expérience souhaités\n- Poste de jour, astreintes partagées\n- Formation continue prise en charge"],
        ['Médecin urgentiste', 'permanent', 'doctor', "Poste à temps plein au service d’accueil des urgences.\n\n- Équipe de huit praticiens\n- Gardes rémunérées\n- Plateau technique complet"],
        ['Pharmacien adjoint', 'permanent', 'pharmacist', "Officine de centre-ville, équipe de cinq personnes.\n\n- Conseil et entretiens pharmaceutiques\n- Un samedi sur deux"],
        ['Pharmacien remplaçant (été)', 'replacement', 'pharmacist', 'Remplacement du titulaire pendant quatre semaines. Officine de quartier, équipe de trois préparateurs.'],
        ['Biologiste médical', 'permanent', 'biologist', "Laboratoire accrédité recherche un biologiste pour son site principal.\n\n- Validation biologique\n- Participation à la démarche qualité"],
        ['Technicien(ne) de laboratoire', 'fixed_term', 'technician', 'Contrat de six mois renouvelable. Prélèvements, hématologie et biochimie automatisées.'],
        ['Manipulateur(trice) en radiologie', 'permanent', 'technician', 'Scanner et IRM, travail en binôme, planning sur quatre jours.'],
        ['Kinésithérapeute', 'freelance', 'physiotherapist', 'Collaboration libérale dans un centre de rééducation équipé : balnéothérapie, plateau de 200 m².'],
        ['Sage-femme', 'permanent', 'midwife', 'Maternité de niveau 2, 1 800 naissances par an. Équipe soudée, formation à l’échographie possible.'],
        ['Médecin généraliste associé', 'partnership', 'doctor', 'Cabinet de groupe cherche un quatrième associé. Secrétariat mutualisé, patientèle assurée.'],
        ['Chirurgien-dentiste collaborateur', 'freelance', 'dentist', 'Cabinet récent, deux fauteuils, radiologie panoramique sur place. Rétrocession attractive.'],
        ['Cadre de santé', 'permanent', 'nurse', 'Encadrement d’une unité de 28 lits de médecine. Expérience du management d’équipe souhaitée.'],
        ['Interne — stage de six mois en cardiologie', 'internship', 'student', 'Stage validant, encadrement quotidien, participation aux visites et aux explorations.'],
        ['Délégué(e) médical(e)', 'permanent', 'pharmacist', 'Visite médicale, région Centre. Véhicule de fonction, formation produit assurée.'],
        ['Ingénieur(e) biomédical(e)', 'permanent', 'technician', 'Maintenance préventive et curative du parc d’équipements, suivi des contrôles qualité.'],
        ['Responsable qualité', 'permanent', 'manager', 'Pilotage de la démarche de certification, gestion des risques et des événements indésirables.'],
        ['Médecin de garde — week-ends', 'on_call', 'doctor', 'Gardes de week-end en clinique, 24 heures, rémunération à la garde.'],
        ['Psychologue clinicien(ne)', 'fixed_term', 'psychologist', 'Mi-temps en service d’oncologie, accompagnement des patients et des équipes.'],
        ['Diététicien(ne)', 'freelance', 'dietitian', 'Vacations hebdomadaires en centre de diabétologie, ateliers d’éducation thérapeutique.'],
        ['Opticien(ne) diplômé(e)', 'permanent', 'optician', 'Magasin de centre-ville, contactologie et basse vision. Débutant accepté.'],
        ['Anesthésiste-réanimateur', 'permanent', 'doctor', 'Activité polyvalente : bloc, maternité, soins intensifs. Équipe de six anesthésistes.'],
        ['Préparateur(trice) en pharmacie', 'permanent', 'technician', 'Officine dynamique, robot de dispensation, équipe de sept personnes.'],
    ];

    /**
     * Category, title, description, price.
     *
     * @var list<array{0: string, 1: string, 2: string, 3: int|null}>
     */
    public const LISTINGS = [
        ['equipment', 'Fauteuil dentaire, très bon état', 'Fauteuil révisé, vendu pour renouvellement du plateau technique. Visible sur rendez-vous.', 38000],
        ['equipment', 'Échographe portable, trois sondes', 'Acheté il y a trois ans, entretien à jour, vendu avec chariot et housse.', 95000],
        ['equipment', 'Autoclave classe B 18 litres', 'Peu servi, carnet d’entretien disponible. Cause double emploi.', 21000],
        ['equipment', 'Table d’examen électrique', 'Hauteur variable, sellerie neuve. À retirer sur place.', 6500],
        ['equipment', 'ECG 12 dérivations avec interprétation', 'Fonctionne parfaitement, vendu avec câbles et papier.', 9000],
        ['equipment', 'Lot de mobilier de salle d’attente', 'Douze chaises, deux tables basses, présentoir. Très bon état.', 4800],
        ['equipment', 'Microscope de laboratoire binoculaire', 'Objectifs 4x à 100x, révisé. Idéal pour un cabinet ou un enseignement.', 7200],
        ['premises', 'Local professionnel à partager, centre-ville', 'Deux salles de consultation disponibles trois jours par semaine, salle d’attente commune.', null],
        ['premises', 'Cabinet médical à louer, 90 m²', 'Rez-de-chaussée, accès aux personnes à mobilité réduite, parking. Proche tramway.', 9500],
        ['premises', 'Plateau de 140 m² en clinique', 'Idéal pour un centre d’imagerie ou de kinésithérapie. Bail professionnel.', 18000],
        ['practice_transfer', 'Cession de cabinet de médecine générale', 'Départ à la retraite. Patientèle fidèle depuis vingt-cinq ans, accompagnement possible six mois.', null],
        ['practice_transfer', 'Cession d’officine de quartier', 'Chiffre d’affaires stable, équipe en place, local récemment rénové.', null],
        ['practice_transfer', 'Cession de cabinet dentaire, deux fauteuils', 'Cabinet équipé, radiologie numérique. Présentation de la patientèle assurée.', null],
        ['partnership', 'Recherche associé pour centre de kinésithérapie', 'Projet d’extension : nouveau plateau technique et balnéothérapie. Apport à discuter.', null],
        ['partnership', 'Cabinet de groupe cherche un pédiatre', 'Trois généralistes et une gynécologue cherchent un pédiatre pour compléter l’offre.', null],
        ['partnership', 'Projet de maison de santé pluridisciplinaire', 'Nous réunissons médecins, infirmiers et kinésithérapeutes autour d’un projet commun.', null],
        ['other', 'Bibliothèque médicale à donner', 'Traités et revues de cardiologie des dix dernières années, à récupérer sur place.', null],
        ['other', 'Blouses et tenues de bloc neuves', 'Lot de quarante tenues, tailles variées, jamais portées.', 2400],
    ];

    /**
     * Profession, specialty, title, body.
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string}>
     */
    public const ADVICE = [
        ['doctor', 'Dermatologie', 'Éruption sous traitement : quand réorienter ?', 'Question générale, sans donnée identifiante : devant une éruption apparue quelques jours après l’introduction d’un nouveau traitement, quels critères vous font demander un avis spécialisé en urgence ?'],
        ['doctor', 'Cardiologie', 'Bilan avant reprise du sport après 45 ans', 'Quel bilan minimal proposez-vous à un adulte sédentaire qui souhaite reprendre la course à pied, en l’absence de symptôme ?'],
        ['pharmacist', 'Officine', 'Substitution en cas de rupture prolongée', 'Comment organisez-vous l’échange avec le prescripteur lorsqu’une spécialité est en rupture durable et qu’aucun équivalent strict n’existe ?'],
        ['doctor', 'Pédiatrie', 'Fièvre du nourrisson : critères d’orientation', 'Je mets à jour la fiche réflexe de notre cabinet. Quels critères retenez-vous pour adresser aux urgences ?'],
        ['biologist', 'Biologie médicale', 'Délai de rendu d’une biopsie en ville', 'Quel délai vous paraît raisonnable à annoncer aux prescripteurs pour une biopsie cutanée standard ?'],
        ['dentist', 'Orthodontie', 'Âge de la première consultation d’orthodontie', 'Les médecins généralistes me posent souvent la question : à quel âge conseillez-vous un premier avis ?'],
        ['physiotherapist', 'Rééducation fonctionnelle', 'Reprise après entorse de cheville', 'Quels critères fonctionnels utilisez-vous pour autoriser la reprise du sport collectif ?'],
        ['doctor', 'Endocrinologie', 'Suivi partagé du diabète de type 2', 'Quel rythme de consultation spécialisée proposez-vous quand le suivi est assuré en médecine générale ?'],
        ['nurse', 'Soins à domicile', 'Organisation des soins de plaies à domicile', 'Comment coordonnez-vous le suivi photo et les transmissions avec le médecin traitant ?'],
        ['doctor', 'Radiologie', 'Demande d’imagerie : les informations utiles', 'Radiologues, quelles informations cliniques souhaitez-vous systématiquement voir figurer sur une demande d’IRM ?'],
        ['psychologist', 'Psychologie clinique', 'Orienter un soignant en difficulté', 'Vers quelles ressources orientez-vous un confrère qui présente des signes d’épuisement professionnel ?'],
        ['doctor', 'Médecine générale', 'Organisation d’une consultation de prévention', 'Quelle trame utilisez-vous pour une consultation de prévention à 50 ans ?'],
    ];

    public const ADVICE_REPLIES = [
        'De notre côté, nous nous appuyons sur une fiche de critères partagée avec l’équipe. Je vous l’envoie volontiers en message privé.',
        'Bonne question. En pratique, je demande un avis dès qu’il existe un signe de gravité ou un doute sur l’évolution.',
        'Nous avons formalisé cela dans un protocole l’an dernier. L’essentiel : tracer l’échange et prévoir une réévaluation rapprochée.',
        'Je rejoins les confrères. J’ajoute qu’un contact téléphonique direct évite beaucoup de pertes de temps.',
        'Les recommandations récentes sont assez claires sur ce point ; je vous transmets la référence.',
    ];

    public const MESSAGES = [
        ['Bonjour, merci d’avoir accepté mon invitation.', 'Bonjour, avec plaisir. Nous exerçons à deux pas l’un de l’autre, je crois.', 'En effet ! Je vous adresserai volontiers des patients.'],
        ['Bonjour, as-tu reçu le nouveau protocole ?', 'Oui, ce matin. Je le relis ce soir et je te fais un retour.', 'Parfait, merci.', 'Deux remarques mineures, je te les envoie demain.'],
        ['Bonsoir, seriez-vous disponible pour un remplacement la première quinzaine d’août ?', 'Bonsoir, en principe oui. Pouvez-vous me préciser les horaires ?', 'Du lundi au vendredi, 9 h–17 h. Secrétariat sur place.', 'Cela me convient, je vous confirme d’ici vendredi.'],
        ['Merci pour ta présentation d’hier, très claire.', 'Merci ! Je t’envoie le support.', 'Super, je le partage avec l’équipe.'],
        ['Bonjour, votre annonce pour l’échographe est-elle toujours d’actualité ?', 'Bonjour, oui. Vous pouvez passer le voir quand vous voulez.', 'Jeudi en fin de journée ?', 'Entendu, à jeudi.'],
        ['Tu viens au congrès le mois prochain ?', 'Oui, inscrit ! On se retrouve sur place ?', 'Avec plaisir. On peut partager le trajet.'],
        ['Bonjour, je vous adresse un confrère qui cherche un stage dans votre service.', 'Bonjour, qu’il m’envoie son CV, nous avons une place en septembre.'],
        ['Bonjour, pourriez-vous me recommander un laboratoire pour l’anatomie pathologique ?', 'Bonjour, nous travaillons avec un laboratoire accrédité, très réactif. Je vous envoie le contact.', 'Merci beaucoup.'],
    ];

    public const SCHOOLS = [
        'Faculté de médecine et de pharmacie de Casablanca', 'Faculté de médecine et de pharmacie de Rabat', 'Faculté de médecine et de pharmacie de Fès',
        'Faculté de médecine et de pharmacie de Marrakech', 'Faculté de médecine dentaire de Casablanca', 'Faculté de médecine dentaire de Rabat',
        'Institut supérieur des professions infirmières et techniques de santé', 'Université Mohammed VI des sciences de la santé',
        'Faculté de médecine et de pharmacie d’Oujda', 'Faculté de médecine et de pharmacie d’Agadir', 'Faculté de médecine et de pharmacie de Tanger',
    ];

    /** @var array<string, list<string>> */
    public const DEGREES = [
        'doctor' => ['Doctorat en médecine', 'Diplôme de spécialité médicale'],
        'dentist' => ['Doctorat en médecine dentaire'],
        'pharmacist' => ['Doctorat en pharmacie'],
        'biologist' => ['Diplôme de spécialité en biologie médicale'],
        'nurse' => ['Licence en soins infirmiers', 'Master en sciences infirmières'],
        'midwife' => ['Licence de sage-femme'],
        'physiotherapist' => ['Licence en kinésithérapie'],
        'optician' => ['Diplôme d’opticien-lunetier'],
        'psychologist' => ['Master en psychologie clinique'],
        'dietitian' => ['Licence en nutrition et diététique'],
        'technician' => ['Licence de technicien de santé'],
        'manager' => ['Master en management des établissements de santé'],
        'student' => ['Baccalauréat sciences de la vie et de la terre'],
    ];

    public const EXTRA_DEGREES = [
        'Diplôme universitaire d’échographie', 'Diplôme universitaire de pédagogie médicale', 'Certificat de gestion des risques en santé',
        'Diplôme universitaire de plaies et cicatrisation', 'Diplôme universitaire de médecine du sport', 'Certificat de recherche clinique',
        'Diplôme universitaire d’éducation thérapeutique', 'Diplôme universitaire de télémédecine',
    ];

    public const SKILLS = [
        'Échographie', 'Éducation thérapeutique', 'Travail en équipe', 'Encadrement de stagiaires', 'Recherche clinique', 'Gestion des risques',
        'Télé-expertise', 'Soins d’urgence', 'Communication avec les patients', 'Démarche qualité', 'Gestion de cabinet', 'Formation continue',
        'Prévention', 'Coordination ville-hôpital', 'Soins palliatifs', 'Hygiène hospitalière', 'Pharmacovigilance', 'Plaies et cicatrisation',
        'Rédaction scientifique', 'Management d’équipe', 'Vaccination', 'Dermatoscopie', 'Petite chirurgie', 'Dossier patient informatisé',
    ];

    public const BIOS = [
        '{title} à {city}. J’aime le travail en équipe et la transmission aux plus jeunes.',
        '{title} depuis {years} ans. Intérêt particulier pour la formation continue et la qualité des soins.',
        'Exerce à {city}. Disponible pour échanger avec les confrères de la région et partager des retours d’expérience.',
        '{title}, {specialty}. Convaincu que la coordination entre professionnels change la vie des patients.',
        'Après plusieurs années à l’hôpital, j’exerce aujourd’hui à {city}. Toujours partant pour un projet collectif.',
        '{specialty} · {city}. Je m’intéresse à la santé numérique et à l’organisation des soins de proximité.',
    ];

    public const REPLACEMENT_DETAILS = [
        'Cabinet de ville, consultations du lundi au vendredi. Secrétariat sur place.', 'Garde de week-end, équipe habituée et accueillante.',
        'Activité soutenue mais bien organisée, logiciel de gestion simple à prendre en main.', 'Logement possible sur place pour un confrère venant d’une autre ville.',
        'Remplacement pour congé de maternité, passation prévue la semaine précédente.', 'Astreinte de nuit, déplacement rare, rémunération à la garde.',
    ];
}
