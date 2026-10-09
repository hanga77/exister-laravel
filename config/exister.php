<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mot de passe du seeder administrateur
    |--------------------------------------------------------------------------
    |
    | Valeur utilisée par AdminUserSeeder uniquement à la création du compte
    | admin@exister-org.com. Surchargeable par ADMIN_SEED_PASSWORD dans .env ;
    | référencé via config() (et non env() directement) pour rester valide
    | même après un `php artisan config:cache`.
    |
    */

    'admin_seed_password' => env('ADMIN_SEED_PASSWORD', 'ChangezMoi!2026'),

    /*
    |--------------------------------------------------------------------------
    | Dossier public (hébergement cPanel)
    |--------------------------------------------------------------------------
    |
    | En production, le site est servi depuis ~/public_html alors que le code
    | vit dans ~/exister. index.php le déclare pour le web, mais artisan
    | (storage:link, filament:assets) l'ignorerait sans ce réglage.
    | Exemple : PUBLIC_PATH=/home/existe5396/public_html
    |
    */

    'public_path' => env('PUBLIC_PATH'),

];
