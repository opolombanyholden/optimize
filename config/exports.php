<?php

/**
 * Tableaux de bord imprimables et téléchargeables (PDF, Excel) : nom de route => titre du document.
 * La barre est ajoutée par layouts/app.blade.php ; le document ne contient que ce que la page montre à la personne
 * (voir _partials/exporter et public/js/exporter.js). Nouveau tableau de bord : ajouter sa route ici.
 */
return [
    'tableaux' => [
        'dashboard'                   => 'Tableau de bord Intranet',
        'finance.dashboard'           => 'Tableau de bord Finance et budget',
        'finance.execution-budgetaire' => 'Exécution budgétaire',
        'rh.dashboard'                => 'Tableau de bord RH et paie',
        'rh.pointages.suivi'          => 'Présences du jour',
        'appro.dashboard'             => 'Tableau de bord Achats et moyens généraux',
        'appro.stock.dashboard'       => 'Tableau de bord Stocks',
        'projet.dashboard'            => 'Tableau de bord Projets',
        'projet.overview'             => 'Tableau de bord du projet',
        'objectifs.dashboard'         => 'Tableau de bord Objectifs et KPI',
        'intranet.pipeline'           => 'Pipeline commercial',
        'social.classement'           => 'Les plus actifs',
        'challenge.index'             => 'Classements du challenge',
        'challenge.moi'               => 'Mon challenge',
        'challenge.gestion.index'     => 'Pilotage du challenge',
        'challenge.gestion.palmares'  => 'Palmarès du challenge',
        'admin.activite.index'        => 'Activité des utilisateurs',
    ],
];
