<?php

// Rôle : routes HTTP du service biens, exposées par Traefik sous /api/biens (préfixe défini dans bootstrap/app.php).
// Tickets Jira : IMMO-2, IMMO-16, IMMO-17, IMMO-18, IMMO-19, IMMO-20
// Les routes des autres tickets seront ajoutées ici (voir STRUCTURE.md).

use App\Http\Controllers\BienController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\Modele3dController;
use App\Http\Controllers\RechercheBienController;
use Illuminate\Support\Facades\Route;

// Lecture publique (visiteurs) : le jeton est facultatif, il sert seulement à voir ses propres brouillons.
Route::get('/', [BienController::class, 'index']);
Route::get('/recherche', [RechercheBienController::class, 'index']);
Route::get('/autour-de-moi', [RechercheBienController::class, 'autourDeMoi']);
Route::get('/carte', [RechercheBienController::class, 'carte']);
Route::get('/{bien}', [BienController::class, 'show'])->whereNumber('bien');
Route::get('/{bien}/modeles-3d', [Modele3dController::class, 'index'])->whereNumber('bien');

// Fichiers des photos, plans (IMMO-19) et modèles 3D (IMMO-20). Seuls les noms produits par MediaService
// et Modele3dService sont acceptés : biens/<id du bien>/<uuid>.jpg|png|webp, sa miniature <uuid>-min.<ext>,
// ou biens/<id du bien>/<uuid>.glb. Aucun « ../ » possible.
Route::get('/fichiers/{chemin}', [MediaController::class, 'fichier'])
    ->where('chemin', 'biens/[0-9]+/[0-9a-f-]{36}((-min)?\.(jpg|png|webp)|\.glb)');

// Gestion par les agences : jeton JWT obligatoire (401 sinon), droits vérifiés par BienPolicy (403 sinon).
Route::middleware('auth:jwt')->group(function () {
    Route::get('/mes-biens', [BienController::class, 'mesBiens']);
    Route::post('/', [BienController::class, 'store']);
    Route::match(['put', 'patch'], '/{bien}', [BienController::class, 'update'])->whereNumber('bien');
    Route::delete('/{bien}', [BienController::class, 'destroy'])->whereNumber('bien');

    // Photos et plans 2D (IMMO-19).
    Route::post('/{bien}/medias', [MediaController::class, 'store'])->whereNumber('bien');
    Route::patch('/{bien}/medias/ordre', [MediaController::class, 'ordonner'])->whereNumber('bien');
    Route::delete('/{bien}/medias/{media}', [MediaController::class, 'destroy'])->whereNumber(['bien', 'media']);

    // Modèles 3D intérieur et extérieur (IMMO-20).
    Route::post('/{bien}/modeles-3d', [Modele3dController::class, 'store'])->whereNumber('bien');
    Route::patch('/{bien}/modeles-3d/{modele}/publier', [Modele3dController::class, 'publier'])->whereNumber(['bien', 'modele']);
    Route::patch('/{bien}/modeles-3d/{modele}/depublier', [Modele3dController::class, 'depublier'])->whereNumber(['bien', 'modele']);
    Route::delete('/{bien}/modeles-3d/{modele}', [Modele3dController::class, 'destroy'])->whereNumber(['bien', 'modele']);
});
