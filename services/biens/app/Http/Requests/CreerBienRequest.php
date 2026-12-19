<?php

namespace App\Http\Requests;

use App\Models\Bien;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Rôle : vérifie le droit de créer une annonce, puis valide ses champs, ses caractéristiques et sa localisation.
 * Tickets Jira : IMMO-16, IMMO-15 (mêmes attributs que les biens de démonstration)
 *
 * agent_id : l'agent connecté est responsable du bien. Seul un admin d'agence peut choisir un autre agent ;
 * envoyé par un agent, ce champ est ignoré. Le service auth (IMMO-11) vérifiera plus tard que cet agent existe.
 */
class CreerBienRequest extends FormRequest
{
    use MessagesBienEnFrancais;

    // Vérifié avant la validation : un utilisateur sans droit reçoit 403, pas le détail des champs.
    public function authorize(): bool
    {
        return Gate::allows('creer', Bien::class);
    }

    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'type_bien' => ['required', Rule::in(Bien::TYPES)],
            'transaction' => ['required', Rule::in(Bien::TRANSACTIONS)],
            'prix' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'statut' => ['sometimes', Rule::in(Bien::STATUTS_A_LA_CREATION)],
            'agent_id' => ['nullable', 'integer', 'min:1'],

            'caracteristiques' => ['required', 'array'],
            ...ReglesCaracteristiques::pour(),

            'localisation' => ['required', 'array'],
            'localisation.ville' => ['required', 'string', 'max:100'],
            'localisation.quartier' => ['nullable', 'string', 'max:100'],
            'localisation.adresse' => ['nullable', 'string', 'max:255'],
            'localisation.latitude' => ['required', 'numeric', 'between:-90,90'],
            'localisation.longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }
}
