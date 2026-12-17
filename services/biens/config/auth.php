<?php

// Rôle : authentification du service biens : un seul guard, « jwt », sans session ni table d'utilisateurs.
// Ticket Jira : IMMO-16

return [

    'defaults' => [
        'guard' => 'jwt',
        'passwords' => null,
    ],

    // Le driver « jwt » est enregistré par App\Providers\AuthJwtServiceProvider.
    'guards' => [
        'jwt' => [
            'driver' => 'jwt',
        ],
    ],

];
