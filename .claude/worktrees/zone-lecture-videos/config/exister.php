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

];
