<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Rôle : événement émis après la création d'une annonce.
 * Ticket Jira : IMMO-16
 *
 * Publié en local pour l'instant ; la diffusion vers RabbitMQ arrive avec IMMO-41 / IMMO-47.
 */
class BienCree
{
    use Dispatchable;

    public function __construct(
        public readonly int $bienId,
        public readonly int $agenceId,
    ) {}
}
