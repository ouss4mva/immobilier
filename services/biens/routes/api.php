<?php

// Rôle : routes HTTP du service biens, exposées par Traefik sous /api/biens (préfixe défini dans bootstrap/app.php).
// Tickets Jira : IMMO-2, IMMO-16, IMMO-17, IMMO-18, IMMO-19, IMMO-21
// Les routes des autres tickets seront ajoutées ici (voir STRUCTURE.md).

use App\Http\Controllers\BienController;
use App\Http\Controllers\DescriptionController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\RechercheBienController;
use Illuminate\Support\Facades\Route;

// Lecture publique (visiteurs) : le jeton est facultatif, il sert seulement à voir ses propres brouillons.
Route::get('/', [BienController::class, 'index']);
Route::get('/recherche', [RechercheBienController::class, 'index']);
Route::get('/autour-de-moi', [RechercheBienController::class, 'autourDeMoi']);
Route::get('/carte', [RechercheBienController::class, 'carte']);
Route::get('/{bien}', [BienController::class, 'show'])->whereNumber('bien');

// Fichiers des photos (IMMO-19). Seuls les noms produits par MediaService sont acceptés :
// biens/<id du bien>/<uuid>.jpg|png|webp et sa miniature <uuid>-min.<ext>. Aucun « ../ » possible.
Route::get('/fichiers/{chemin}', [MediaController::class, 'fichier'])
    ->where('chemin', 'biens/[0-9]+/[0-9a-f-]{36}(-min)?\.(jpg|png|webp)');

// Gestion par les agences : jeton JWT obligatoire (401 sinon), droits vérifiés par BienPolicy (403 sinon).
Route::middleware('auth:jwt')->group(function () {
    Route::get('/mes-biens', [BienController::class, 'mesBiens']);
    Route::post('/', [BienController::class, 'store']);
    Route::match(['put', 'patch'], '/{bien}', [BienController::class, 'update'])->whereNumber('bien');
    Route::delete('/{bien}', [BienController::class, 'destroy'])->whereNumber('bien');

    // Photos (IMMO-19).
    Route::post('/{bien}/medias', [MediaController::class, 'store'])->whereNumber('bien');
    Route::patch('/{bien}/medias/ordre', [MediaController::class, 'ordonner'])->whereNumber('bien');
    Route::delete('/{bien}/medias/{media}', [MediaController::class, 'destroy'])->whereNumber(['bien', 'media']);

    // Description automatique (IMMO-21) : 10 demandes par minute et par utilisateur au plus.
    Route::post('/{bien}/description/generer', [DescriptionController::class, 'generer'])
        ->whereNumber('bien')
        ->middleware('throttle:10,1');
});
