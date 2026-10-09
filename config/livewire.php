<?php

// Seule la clé surchargée figure ici : le reste vient de la config du paquet. La clé est
// remplacée en bloc (fusion au premier niveau), d'où la reprise des valeurs par défaut.
return [
    'temporary_file_upload' => [
        'disk' => null,
        // 20 Mo au lieu de 12, pour les rapports déposés depuis le panel.
        'rules' => ['required', 'file', 'max:20480'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],
];
