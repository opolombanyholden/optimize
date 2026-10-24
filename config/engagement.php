<?php

/**
 * Implication des utilisateurs (classement du Réseau social, badges, statistiques).
 * Points : l'assiduité et les contributions utiles comptent ; la simple consultation rapporte peu.
 */
return [
    'points' => [
        'jour_actif'      => 10,  // par jour où la personne a utilisé la plateforme
        'pages_par_point' => 25,  // 1 point par tranche de 25 pages consultées dans la journée…
        'pages_max_jour'  => 3,   // … au plus 3 points par jour
        // Contributions (par élément créé dans le mois)
        'annonce'         => 8,
        'actualite'       => 8,
        'publication'     => 5,   // fil du Réseau social
        'commentaire'     => 2,
        'evenement'       => 5,
        'rapport'         => 10,  // compte rendu, rapport de réunion / de mission
        'document'        => 4,   // ressource, archive, média
        'wiki'            => 8,
        'courrier_traite' => 4,
        'contact'         => 2,
        'tache_terminee'  => 6,
    ],

    // Badges automatiques (attribués au début du mois suivant)
    'badges' => [
        'top3'   => ['Top 3 du mois', 'fa-trophy'],
        // Avec un challenge en cours : jours de connexion active, points du parcours interne / ambassadeur du mois
        'assidu' => ['Assidu', 'fa-calendar-check', 'jours' => 18, 'jours_challenge' => 15],
        'plume'  => ['Plume', 'fa-feather-pointed', 'rapports' => 3],    // hors challenge : au moins 3 comptes rendus / rapports
        'moteur' => ['Moteur', 'fa-bolt', 'contributions' => 120, 'interne_challenge' => 180],
        'ambassadeur' => ['Ambassadeur', 'fa-bullhorn', 'externe_challenge' => 100],
    ],

    'classement_taille' => 10,
];
