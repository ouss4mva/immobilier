<?php

// Rôle : routes HTTP du service biens, exposées par Traefik sous /api/biens (préfixe défini dans bootstrap/app.php).
// Tickets Jira : IMMO-2, IMMO-16, IMMO-17, IMMO-18
// Les routes des autres tickets seront ajoutées ici (voir STRUCTURE.md).

use App\Http\Controllers\BienController;
use App\Http\Controllers\RechercheBienController;
use Illuminate\Support\Facades\Route;

// Lecture publique (visiteurs) : le jeton est facultatif, il sert seulement à voir ses propres brouillons.
Route::get('/', [BienController::class, 'index']);
Route::get('/recherche', [RechercheBienController::class, 'index']);
Route::get('/autour-de-moi', [RechercheBienController::class, 'autourDeMoi']);
Route::get('/carte', [RechercheBienController::class, 'carte']);
Route::get('/{bien}', [BienController::class, 'show'])->whereNumber('bien');

// Gestion par les agences : jeton JWT obligatoire (401 sinon), droits vérifiés par BienPolicy (403 sinon).
Route::middleware('auth:jwt')->group(function () {
    Route::get('/mes-biens', [BienController::class, 'mesBiens']);
    Route::post('/', [BienController::class, 'store']);
    Route::match(['put', 'patch'], '/{bien}', [BienController::class, 'update'])->whereNumber('bien');
    Route::delete('/{bien}', [BienController::class, 'destroy'])->whereNumber('bien');
});
