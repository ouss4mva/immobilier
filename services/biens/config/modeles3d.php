<?php

// Rôle : réglages des modèles 3D d'une annonce (stockage, poids maximal, licences acceptées).
// Ticket Jira : IMMO-20

return [

    // Même disque que les photos (config/medias.php) : les .glb sont rangés dans biens/<id>/.
    'disque' => env('STOCKAGE_MEDIAS_DISQUE', 'public'),

    // Fichier .glb envoyé : 30 Mo au plus. PHP doit l'accepter aussi (voir php/uploads.ini).
    'poids_max_ko' => 30 * 1024,

    // Licences proposées à l'agence (ni NC ni ND : voir la migration des crédits).
    'licences' => ['CC0', 'CC-BY', 'propre'],

];
