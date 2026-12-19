<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Rôle : l'IA ne peut pas rédiger la description, et un nouvel essai n'y changerait rien
 * (clé absente, demande refusée, réponse vide, trop longue ou contenant un lien ou un numéro).
 * Le job utilise alors le modèle de phrases.
 * Ticket Jira : IMMO-21
 */
class DescriptionImpossible extends RuntimeException {}
