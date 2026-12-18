<?php

return [

    /*
    |--------------------------------------------------------------------------
    | IPs / réseaux officiels de l'entreprise
    |--------------------------------------------------------------------------
    |
    | Liste de CIDR ou IPs uniques considérés comme « intranet ».
    | Si l'IP du pointage correspond à l'un de ces réseaux, le pointage
    | est marqué « intranet » et validé automatiquement.
    | Sinon → marqué « teletravail » et requiert validation du N+1.
    |
    | Configurable via .env : POINTAGE_INTRANET_IPS="203.0.113.0/24,198.51.100.42"
    |
    */
    'intranet_ips' => array_filter(array_map('trim', explode(',', (string) env('POINTAGE_INTRANET_IPS', '')))),

    /*
    |--------------------------------------------------------------------------
    | Tolérance « localhost » en dev
    |--------------------------------------------------------------------------
    |
    | Si true, les IPs 127.0.0.1, ::1, et 10.0.0.0/8 / 192.168.0.0/16 sont
    | considérées comme intranet. À désactiver en production.
    |
    */
    'tolerate_local' => env('POINTAGE_TOLERATE_LOCAL', true),

    /*
    |--------------------------------------------------------------------------
    | Plage horaire de pointage acceptée
    |--------------------------------------------------------------------------
    |
    | Si non null, les pointages hors de cette plage sont refusés.
    | Format HH:MM. Ex : ['05:00', '23:00'].
    |
    */
    'horaire_min' => env('POINTAGE_HORAIRE_MIN'),
    'horaire_max' => env('POINTAGE_HORAIRE_MAX'),

    /*
    |--------------------------------------------------------------------------
    | Heures normales par défaut (utilisé si entrée/sortie non précisées)
    |--------------------------------------------------------------------------
    */
    'h_normales_defaut' => env('POINTAGE_H_NORMALES_DEFAUT', 8.0),

    /*
    |--------------------------------------------------------------------------
    | Heure des pointages
    |--------------------------------------------------------------------------
    |
    | L'application travaille en UTC : les heures d'arrivée et de départ sont
    | notées dans ce fuseau (Libreville = UTC+1).
    |
    */
    'fuseau' => env('POINTAGE_FUSEAU', 'Africa/Libreville'),

    // Un nouveau scan dans ce délai est ignoré (double appui, page rechargée)
    'delai_double_scan' => (int) env('POINTAGE_DELAI_DOUBLE_SCAN', 5), // minutes

    // Temps laissé entre le scan et la confirmation (connexion ou saisie du PIN comprises)
    'duree_scan' => 10, // minutes

    /*
    |--------------------------------------------------------------------------
    | Anti-bruteforce PIN
    |--------------------------------------------------------------------------
    */
    'pin_max_tentatives' => env('POINTAGE_PIN_MAX_TENTATIVES', 5),
    'pin_fenetre_secondes' => env('POINTAGE_PIN_FENETRE_SECONDES', 600), // 10 min

];
