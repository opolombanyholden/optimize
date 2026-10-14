<?php

/**
 * Verrouillage d'anciennes adresses de l'application.
 * Sur un hôte listé, l'application n'est accessible qu'avec le code d'accès,
 * et uniquement aux rôles autorisés une fois connecté. Les autres sont renvoyés
 * vers l'adresse principale (APP_URL).
 *
 *   VERROU_HOTES=anpiconnect.ga,www.anpiconnect.ga
 *   VERROU_CODE='$2y$12$...'   ← empreinte bcrypt (recommandé, entre apostrophes) ou code en clair
 */
return [
    'hotes' => array_values(array_filter(array_map(
        fn($h) => strtolower(trim($h)),
        explode(',', (string) env('VERROU_HOTES', ''))
    ))),
    'code'  => env('VERROU_CODE'),
    'roles' => ['super-admin', 'admin'],
    // Durée de validité du code saisi (minutes)
    'duree' => 720,
];
