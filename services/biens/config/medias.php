<?php

// Rôle : réglages des photos, plans 2D et photo 360° d'une annonce (stockage, tailles, limites).
// Tickets Jira : IMMO-19, IMMO-20 (photo 360°)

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

    // Photo 360° (IMMO-20) : JPEG de 15 Mo au plus, 8192 px de large au plus à l'envoi (au-delà, trop de mémoire
    // pour la décoder), réduite à 4096 px : la taille que les cartes graphiques des téléphones savent afficher.
    'poids_max_ko_360' => 15 * 1024,
    'largeur_max_envoi_360' => 8192,
    'largeur_max_360' => 4096,

    // Nombre maximal de médias par bien, selon leur type (une seule photo 360° : la nouvelle remplace l'ancienne).
    'maximum_par_bien' => [
        'photo' => 20,
        'plan_2d' => 5,
    ],

    // Photos de démonstration (PhotosDemoSeeder) : le CSV, et le nombre de biens à charger.
    // PHOTOS_LIMIT vide = tous les biens (environ 270 Mo copiés) ; 50 = les 50 premiers biens du CSV seulement.
    'photos_demo_csv' => database_path('seeders/data/photos/photos_biens_demo_maroc.csv'),
    'photos_demo_limite' => env('PHOTOS_LIMIT') ? (int) env('PHOTOS_LIMIT') : null,

];
