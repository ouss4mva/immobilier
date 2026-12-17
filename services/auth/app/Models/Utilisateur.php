<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Rôle : table utilisateurs : compte de connexion et rôle (client, agent, agence, super admin). Base auth_db.
 * Tickets Jira : IMMO-8, IMMO-11
 */
class Utilisateur extends Authenticatable
{
}
