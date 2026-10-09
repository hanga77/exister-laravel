<?php

// Seule la clé surchargée figure ici : le reste vient de la config du paquet.
return [
    // Les fichiers envoyés depuis le panel (logos, photos, rapports) sont destinés au site
    // public. Par défaut Filament utilise FILESYSTEM_DISK=local, un disque privé que le
    // site ne sert pas : les fichiers étaient introuvables (404) côté visiteurs.
    // Tout champ d'envoi destiné à un document PRIVÉ (pièce d'identité, justificatif…)
    // doit donc préciser ->disk('local') ou ->visibility('private') explicitement.
    'default_filesystem_disk' => env('FILAMENT_FILESYSTEM_DISK', 'public'),
];
