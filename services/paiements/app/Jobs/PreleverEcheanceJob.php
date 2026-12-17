<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Rôle : prélève une échéance mensuelle en arrière-plan.
 * Ticket Jira : IMMO-35
 */
class PreleverEcheanceJob implements ShouldQueue
{
}
