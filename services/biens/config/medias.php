<?php

// Rôle : réglages des photos et plans 2D d'une annonce (stockage, tailles, limites).
// Ticket Jira : IMMO-19

return [

    // Disque Laravel où sont rangés les fichiers. « public » = storage/app/public
    // (en Docker, ce dossier devra être un volume : voir IMMO-47 dans STRUCTURE.md).
    'disque' => env('STOCKAGE_MEDIAS_DISQUE', 'public'),

    // Les fichiers sont servis par l'API elle-même (GET /api/biens/fichiers/…) :
    // la gateway Traefik ne transmet au service que les adresses /api/biens/*.
    'prefixe_url' => '/api/biens/fichiers/',

    // Largeur maximale (en pixels) de l'image enregistrée et de sa miniature.
    'largeur_max' => 1600,
    'largeur_miniature' => 400,

    // Fichier envoyé : 5 Mo au plus. Au-delà de 25 mégapixels, décoder l'image demanderait trop de mémoire.
    'poids_max_ko' => 5 * 1024,
    'pixels_max' => 25_000_000,

    // Nombre maximal de médias par bien, selon leur type.
    'maximum_par_bien' => [
        'photo' => 20,
        'plan_2d' => 5,
    ],

];
