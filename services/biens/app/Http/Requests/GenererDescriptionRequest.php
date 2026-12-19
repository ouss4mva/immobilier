<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Rôle : vérifie le droit de relancer la description automatique d'un bien (agent ou admin de l'agence).
 * Ticket Jira : IMMO-21
 *
 * Un client reçoit 403. La demande n'a pas de champ : tout vient des caractéristiques du bien.
 */
class GenererDescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('modifier', $this->route('bien'));
    }

    public function rules(): array
    {
        return [];
    }
}
