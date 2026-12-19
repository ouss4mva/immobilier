<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Rôle : l'IA a répondu 429 (trop de demandes ou quota atteint) : il faut réessayer après $secondes.
 * Ticket Jira : IMMO-21
 */
class IaSurchargee extends RuntimeException
{
    public function __construct(public readonly int $secondes)
    {
        parent::__construct("L'IA demande d'attendre {$secondes} secondes (erreur 429).");
    }
}
