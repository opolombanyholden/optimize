<?php

/**
 * Types de fichiers acceptés à l'envoi (App\Support\Fichiers).
 * Chaque champ d'envoi déclare ce qu'il attend (photo, document, tableur…) : seules ces extensions
 * passent, côté navigateur (attribut accept) comme côté serveur (règle mimes + contrôle FichierSur).
 * Les extensions « interdites » sont refusées partout, même dans un champ qui accepte « tout document ».
 */
return [
    'profils' => [
        'image'     => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'pdf'       => ['pdf'],
        'texte'     => ['doc', 'docx', 'odt', 'rtf', 'txt'],
        'tableur'   => ['xls', 'xlsx', 'ods', 'csv'],
        'diaporama' => ['ppt', 'pptx', 'odp'],
        'audio'     => ['mp3', 'wav', 'ogg', 'oga', 'm4a', 'aac', 'webm', 'opus'],
        'video'     => ['mp4', 'webm', 'mov', 'm4v', 'avi', 'mkv'],
        'archive'   => ['zip'],
        // Groupes usuels
        'document'  => ['@pdf', '@texte', '@tableur', '@diaporama'],
        'piece'     => ['@image', '@document'],                       // pièce jointe / justificatif
        'media'     => ['@image', '@video', '@audio'],
        'ged'       => ['@piece', '@audio', '@video', '@archive'],    // GED, archives, pièces de mail
    ],

    // Jamais acceptées : code exécutable côté serveur ou navigateur, scripts, binaires, fichiers de configuration
    'interdites' => [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps', 'pgif', 'inc',
        'html', 'htm', 'xhtml', 'shtml', 'xht', 'svg', 'svgz', 'xml', 'xsl', 'hta', 'js', 'mjs', 'cjs', 'jsx', 'ts', 'vue',
        'asp', 'aspx', 'ashx', 'asmx', 'cer', 'jsp', 'jspx', 'cfm', 'cgi', 'pl', 'py', 'pyc', 'rb', 'lua', 'go', 'java', 'class', 'jar', 'war',
        'sh', 'bash', 'zsh', 'csh', 'ksh', 'bat', 'cmd', 'com', 'exe', 'dll', 'msi', 'msp', 'scr', 'pif', 'vbs', 'vbe', 'wsf', 'ps1', 'psm1', 'reg', 'lnk',
        'htaccess', 'htpasswd', 'ini', 'env', 'conf', 'config', 'user', 'sql', 'so', 'dylib', 'apk', 'app', 'dmg', 'deb', 'rpm',
    ],

    // Types détectés à partir du contenu (pas du nom) toujours refusés
    'types_interdits' => [
        'text/x-php', 'application/x-php', 'application/x-httpd-php', 'application/x-httpd-php-source',
        'text/html', 'application/xhtml+xml', 'image/svg+xml', 'text/javascript', 'application/javascript', 'application/x-javascript',
        'application/x-sh', 'text/x-shellscript', 'application/x-csh', 'text/x-perl', 'text/x-python', 'text/x-script.python',
        'application/x-msdownload', 'application/x-dosexec', 'application/x-executable', 'application/x-sharedlib', 'application/x-mach-binary',
        'application/java-archive', 'application/x-java-archive',
    ],
];
