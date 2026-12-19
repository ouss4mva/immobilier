<?php

namespace App\Http\Requests;

use App\Models\Bien;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Rôle : vérifie que l'utilisateur est un agent ou un admin de l'agence, puis valide une modification partielle d'annonce.
 * Tickets Jira : IMMO-16, IMMO-15 (mêmes attributs que les biens de démonstration), IMMO-21 (mode de description)
 *
 * Seuls les champs envoyés sont modifiés. agent_id n'est pas modifiable ici.
 * Passer en mode_description « manuel » : sans description envoyée, le texte actuel est gardé (pour retoucher une
 * description générée) ; il faut alors qu'il ait 30 caractères au moins, sinon la description est obligatoire.
 */
class ModifierBienRequest extends FormRequest
{
    use MessagesBienEnFrancais;

    // Vérifié avant la validation : un client reçoit 403, quels que soient les champs envoyés.
    public function authorize(): bool
    {
        return Gate::allows('modifier', $this->route('bien'));
    }

    public function rules(): array
    {
        return [
            'titre' => ['sometimes', 'required', 'string', 'max:150'],
            'mode_description' => ['sometimes', Rule::in(Bien::MODES_DESCRIPTION)],
            'description' => $this->input('mode_description') === 'manuel'
                ? [Rule::requiredIf(fn () => mb_strlen((string) $this->route('bien')->description) < Bien::DESCRIPTION_MIN),
                    'string', 'min:'.Bien::DESCRIPTION_MIN, 'max:5000']
                : ['sometimes', 'nullable', 'string', 'max:5000'],
            'type_bien' => ['sometimes', 'required', Rule::in(Bien::TYPES)],
            'transaction' => ['sometimes', 'required', Rule::in(Bien::TRANSACTIONS)],
            'prix' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'statut' => ['sometimes', 'required', Rule::in(Bien::STATUTS)],

            'caracteristiques' => ['sometimes', 'array'],
            ...ReglesCaracteristiques::pour(modification: true),

            'localisation' => ['sometimes', 'array'],
            'localisation.ville' => ['sometimes', 'required', 'string', 'max:100'],
            'localisation.quartier' => ['sometimes', 'nullable', 'string', 'max:100'],
            'localisation.adresse' => ['sometimes', 'nullable', 'string', 'max:255'],
            'localisation.latitude' => ['sometimes', 'required', 'numeric', 'between:-90,90'],
            'localisation.longitude' => ['sometimes', 'required', 'numeric', 'between:-180,180'],
        ];
    }
}
