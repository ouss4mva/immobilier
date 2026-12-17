<?php

namespace App\Http\Requests;

use App\Models\Bien;
use App\Models\Caracteristique;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Rôle : vérifie que l'utilisateur est de l'agence propriétaire, puis valide une modification partielle d'annonce.
 * Ticket Jira : IMMO-16
 *
 * Seuls les champs envoyés sont modifiés. agence_id et agent_id ne sont jamais modifiables.
 */
class ModifierBienRequest extends FormRequest
{
    // Vérifié avant la validation : l'agence A reçoit 403 sur un bien de l'agence B, quels que soient les champs.
    public function authorize(): bool
    {
        return Gate::allows('modifier', $this->route('bien'));
    }

    public function rules(): array
    {
        return [
            'titre' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'type_bien' => ['sometimes', 'required', Rule::in(Bien::TYPES)],
            'transaction' => ['sometimes', 'required', Rule::in(Bien::TRANSACTIONS)],
            'prix' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'statut' => ['sometimes', 'required', Rule::in(Bien::STATUTS)],

            'caracteristiques' => ['sometimes', 'array'],
            'caracteristiques.surface' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999.99'],
            'caracteristiques.nb_chambres' => ['sometimes', 'integer', 'between:0,50'],
            'caracteristiques.nb_salles_bain' => ['sometimes', 'integer', 'between:0,50'],
            'caracteristiques.etage' => ['sometimes', 'nullable', 'integer', 'between:-5,120'],
            'caracteristiques.age' => ['sometimes', 'nullable', 'integer', 'between:0,1000'],
            'caracteristiques.etat' => ['sometimes', 'nullable', Rule::in(Caracteristique::ETATS)],
            'caracteristiques.ascenseur' => ['sometimes', 'boolean'],
            'caracteristiques.parking' => ['sometimes', 'boolean'],
            'caracteristiques.piscine' => ['sometimes', 'boolean'],
            'caracteristiques.jardin' => ['sometimes', 'boolean'],
            'caracteristiques.securite' => ['sometimes', 'boolean'],

            'localisation' => ['sometimes', 'array'],
            'localisation.ville' => ['sometimes', 'required', 'string', 'max:100'],
            'localisation.quartier' => ['sometimes', 'nullable', 'string', 'max:100'],
            'localisation.adresse' => ['sometimes', 'nullable', 'string', 'max:255'],
            'localisation.latitude' => ['sometimes', 'required', 'numeric', 'between:-90,90'],
            'localisation.longitude' => ['sometimes', 'required', 'numeric', 'between:-180,180'],
        ];
    }
}
