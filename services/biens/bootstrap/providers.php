<?php

// Rôle : liste des service providers du service biens.
// Tickets Jira : IMMO-2, IMMO-16, IMMO-21

use App\Providers\AuthJwtServiceProvider;
use App\Providers\DescriptionServiceProvider;

return [
    AuthJwtServiceProvider::class,
    DescriptionServiceProvider::class,
];
