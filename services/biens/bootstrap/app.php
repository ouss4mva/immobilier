<?php

// Rôle : démarre l'application Laravel du service biens (routes API sous /api/biens, réponses JSON).
// Tickets Jira : IMMO-2, IMMO-15

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // Traefik transmet /api/biens/* à ce service : le préfixe est gardé tel quel.
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/biens',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Pas de page de connexion dans un service API : un visiteur non authentifié reçoit 401, sans redirection.
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Service API uniquement : toutes les erreurs sont rendues en JSON.
        $exceptions->shouldRenderJsonWhen(fn () => true);
    })->create();
