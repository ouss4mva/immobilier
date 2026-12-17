<?php

// Rôle : configuration de la vérification des jetons JWT émis par le service auth.
// Tickets Jira : IMMO-16 (vérification), IMMO-8 (émission côté auth)

return [

    // Clé publique RSA (PEM) du service auth. Seul auth détient la clé privée et peut signer :
    // biens ne fait que vérifier. Dans .env, les retours à la ligne du PEM peuvent s'écrire \n.
    'cle_publique' => env('AUTH_JWT_PUBLIC_KEY'),

    // Tolérance en secondes sur exp / nbf / iat, pour les petites différences d'horloge entre conteneurs.
    'marge_secondes' => (int) env('AUTH_JWT_MARGE_SECONDES', 30),

];
