<?php

// Rôle : réglages de la description automatique d'un bien.
// Ticket Jira : IMMO-21
//
// La clé Gemini se met seulement dans .env (jamais dans le code ni dans Git). Elle n'est jamais
// journalisée ni envoyée au frontend.

return [
    // gemini : texte rédigé en ligne par Gemini (niveau gratuit), avec repli sur le modèle de phrases.
    // modele : phrases assemblées en PHP, sans réseau.
    'fournisseur' => env('DESCRIPTION_PROVIDER', 'modele'),

    // Délai maximal d'un appel à Gemini, en secondes.
    'delai' => (int) env('DESCRIPTION_TIMEOUT', 20),

    'gemini' => [
        'cle' => env('GEMINI_API_KEY'),
        'modele' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'url' => 'https://generativelanguage.googleapis.com/v1beta/interactions',
        'max_output_tokens' => 300,
    ],
];
