<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Rôle : envoie le rappel 24h avant la visite.
 * Ticket Jira : IMMO-43
 */
class EnvoyerRappelVisiteJob implements ShouldQueue
{
}
