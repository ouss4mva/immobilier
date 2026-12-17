<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Rôle : consomme les événements RabbitMQ des autres services et les transmet aux listeners.
 * Ticket Jira : IMMO-41
 */
class EcouterRabbitmqCommand extends Command
{
}
