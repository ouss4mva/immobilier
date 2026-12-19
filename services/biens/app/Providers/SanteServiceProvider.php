<?php

namespace App\Providers;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Rôle : la route de santé /up vérifie aussi la base de données (healthcheck Docker).
 * Ticket Jira : IMMO-22
 *
 * Laravel répond 200 sur /up s'il démarre ; si la base ne répond pas, l'exception fait répondre 500.
 */
class SanteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(DiagnosingHealth::class, function () {
            DB::connection()->getPdo();
        });
    }
}
