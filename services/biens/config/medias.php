<?php

// Rôle : réglages des photos d'une annonce (stockage, tailles, limites).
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

    // Nombre maximal de photos par bien.
    'maximum_photos' => 20,

    // Photos de démonstration (PhotosDemoSeeder) : le CSV, et le nombre de biens à charger.
    // PHOTOS_LIMIT vide = tous les biens (environ 270 Mo copiés) ; 50 = les 50 premiers biens du CSV seulement.
    'photos_demo_csv' => database_path('seeders/data/photos/photos_biens_demo_maroc.csv'),
    'photos_demo_limite' => env('PHOTOS_LIMIT') ? (int) env('PHOTOS_LIMIT') : null,

];
