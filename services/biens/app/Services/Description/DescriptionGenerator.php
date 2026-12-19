<?php

namespace App\Services\Description;

use App\Models\Bien;

/**
 * Rôle : rédige la description d'un bien à partir de ses seules caractéristiques connues.
 * Ticket Jira : IMMO-21
 *
 * Deux implémentations : GenerateurGemini (en ligne) et GenerateurModele (phrases en PHP, sans réseau).
 * Le choix se fait par DESCRIPTION_PROVIDER dans .env (voir DescriptionServiceProvider).
 */
interface DescriptionGenerator
{
    /** Renvoie la description prête à enregistrer. */
    public function generer(Bien $bien): string;
}
