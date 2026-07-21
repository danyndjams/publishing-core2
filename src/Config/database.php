<?php
// publishing-core/config/database.php

return [
    /*
    |--------------------------------------------------------------------------
    | Connexion par défaut
    |--------------------------------------------------------------------------
    */
    'default' => 'wordpress',

    /*
    |--------------------------------------------------------------------------
    | Connexions disponibles
    |--------------------------------------------------------------------------
    */
    'connections' => [
        'wordpress' => [
            'driver' => 'mysql',
            'host' => DB_HOST,
            'database' => DB_NAME,
            'username' => DB_USER,
            'password' => DB_PASSWORD,
            'prefix' => $GLOBALS['wpdb']->prefix,
        ],
    ],
];