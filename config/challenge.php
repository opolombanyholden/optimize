<?php

/**
 * Valeurs par défaut d'un nouveau challenge (« Les plus actifs »). Une fois le challenge créé,
 * le barème, les prix et les règles sont modifiables dans Administration › Challenge.
 * Barème : points par action, plafond par semaine ; plafond global de chaque parcours.
 */
return [
    'nom'       => 'Challenge ANPI Connect',
    'signature' => 'Je me connecte, je participe, je rayonne !',
    'cagnotte'  => 200000,
    'duree_mois' => 3,

    'parcours' => [
        'interne' => ['libelle' => 'ANPI Connect Actif', 'plafond' => 60],
        'externe' => ['libelle' => 'Ambassadeur ANPI', 'plafond' => 40],
    ],

    'bareme' => [
        // Parcours interne : comptés automatiquement par la plateforme
        'connexion'    => ['parcours' => 'interne', 'points' => 2,  'plafond' => 10, 'libelle' => 'Connexion active avec consultation utile', 'unite' => 'jour'],
        'consultation' => ['parcours' => 'interne', 'points' => 2,  'plafond' => 10, 'libelle' => 'Consultation de contenus distincts'],
        'contribution' => ['parcours' => 'interne', 'points' => 5,  'plafond' => 10, 'libelle' => 'Commentaire ou contribution'],
        'sondage'      => ['parcours' => 'interne', 'points' => 5,  'plafond' => 10, 'libelle' => 'Sondage ou quiz interne'],
        'idee'         => ['parcours' => 'interne', 'points' => 10, 'plafond' => 10, 'libelle' => "Idée d'amélioration validée"],
        'service'      => ['parcours' => 'interne', 'points' => 5,  'plafond' => 10, 'libelle' => "Usage d'un service ou processus métier"],
        // Parcours ambassadeur : déclarés par l'agent (lien ou preuve), validés par la commission
        'reaction'     => ['parcours' => 'externe', 'points' => 1,  'plafond' => 5,  'libelle' => 'Réaction à une publication officielle'],
        'commentaire_rs' => ['parcours' => 'externe', 'points' => 3, 'plafond' => 9, 'libelle' => 'Commentaire pertinent'],
        'partage'      => ['parcours' => 'externe', 'points' => 5,  'plafond' => 15, 'libelle' => 'Partage avec un texte personnel'],
        'campagne'     => ['parcours' => 'externe', 'points' => 5,  'plafond' => 5,  'libelle' => 'Participation à une campagne identifiée'],
        'suggestion'   => ['parcours' => 'externe', 'points' => 6,  'plafond' => 6,  'libelle' => 'Suggestion de contenu ou témoignage'],
    ],

    // Prix mensuels, attribués dans cet ordre (montant décroissant) : une seule dotation par agent et par mois,
    // un agent déjà primé laisse le prix suivant au suivant éligible.
    'prix' => [
        ['code' => 'general_1',     'libelle' => '1er du classement général',  'montant' => 40000, 'classement' => 'general', 'rang' => 1],
        ['code' => 'general_2',     'libelle' => '2e du classement général',   'montant' => 30000, 'classement' => 'general', 'rang' => 2],
        ['code' => 'actif',         'libelle' => 'Champion ANPI Connect Actif', 'montant' => 30000, 'classement' => 'interne', 'rang' => 1],
        ['code' => 'ambassadeur',   'libelle' => 'Champion Ambassadeur ANPI',  'montant' => 30000, 'classement' => 'externe', 'rang' => 1],
        ['code' => 'general_3',     'libelle' => '3e du classement général',   'montant' => 20000, 'classement' => 'general', 'rang' => 3],
        ['code' => 'progression_1', 'libelle' => 'Meilleure progression',      'montant' => 15000, 'classement' => 'progression', 'rang' => 1],
        ['code' => 'progression_2', 'libelle' => 'Deuxième progression',       'montant' => 15000, 'classement' => 'progression', 'rang' => 2],
        ['code' => 'tirage_1',      'libelle' => 'Tirage au sort',             'montant' => 10000, 'classement' => 'tirage', 'rang' => 1],
        ['code' => 'tirage_2',      'libelle' => 'Tirage au sort',             'montant' => 10000, 'classement' => 'tirage', 'rang' => 2],
    ],

    'regles' => [
        'pages_consultation_utile' => 3,   // une journée compte comme « connexion active » à partir de 3 pages vues
        'tirage_points_internes'   => 30,  // éligibilité au tirage : au moins 30 points internes…
        'tirage_semaines'          => 2,   // … sur au moins 2 semaines du mois
        'contestation_jours_ouvres' => 3,
    ],
];
