<?php

/**
 * Liens de téléchargement affichés dans la fenêtre de démarrage (sélecteur d'espaces).
 * Vides tant que les applications natives ne sont pas publiées : la vignette affiche « Bientôt ».
 */
return [
    'android' => env('APP_ANDROID_URL'),   // Google Play ou fichier .apk
    'ios' => env('APP_IOS_URL'),           // App Store
    'windows' => env('APP_WINDOWS_URL'),   // installateur .exe / Microsoft Store
    'mac' => env('APP_MAC_URL'),           // .dmg / Mac App Store
    'lanceur' => env('APP_LANCEUR_URL'),   // lanceur web (dossier lanceur/), ex. https://app.mondomaine.com
];
