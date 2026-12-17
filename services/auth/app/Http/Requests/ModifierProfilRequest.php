<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Rôle : valide les champs du profil (dont CIN et date de naissance).
 * Tickets Jira : IMMO-10, IMMO-12
 */
class ModifierProfilRequest extends FormRequest
{
}
