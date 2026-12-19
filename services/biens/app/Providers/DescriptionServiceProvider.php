<?php

namespace App\Providers;

use App\Services\Description\DescriptionGenerator;
use App\Services\Description\GenerateurGemini;
use App\Services\Description\GenerateurModele;
use Illuminate\Support\ServiceProvider;

/**
 * Rôle : choisit le générateur de description d'après DESCRIPTION_PROVIDER (gemini ou modele, défaut modele).
 * Ticket Jira : IMMO-21
 */
class DescriptionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DescriptionGenerator::class, fn ($app) => config('description.fournisseur') === 'gemini'
            ? $app->make(GenerateurGemini::class)
            : $app->make(GenerateurModele::class));
    }
}
