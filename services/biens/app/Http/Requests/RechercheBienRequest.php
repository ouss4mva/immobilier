<?php

namespace App\Http\Requests;

use App\Models\Bien;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Rôle : valide les filtres de recherche (transaction, ville, quartier, prix, surface, chambres, équipements).
 * Tickets Jira : IMMO-17, IMMO-15 (prix sans mélange d'unités)
 *
 * Tous les filtres sont facultatifs et se combinent (ET). Un équipement à faux ou absent ne filtre pas :
 * « ascenseur = non » veut dire « peu importe », pas « sans ascenseur ».
 *
 * Un paramètre inconnu ou mal écrit (« chambres », « surface », « chambre_min »…) est ignoré sans erreur :
 * la réponse est 200 et la recherche se fait sans ce filtre. Seuls les paramètres de rules() sont lus.
 *
 * Le prix n'a pas la même unité selon la transaction (prix de vente, loyer par mois, prix par nuit) :
 * prix_min et prix_max ne sont acceptés qu'avec une seule transaction (vente, location_longue ou location_courte).
 */
class RechercheBienRequest extends FormRequest
{
    public const EQUIPEMENTS = ['ascenseur', 'parking', 'piscine'];

    /** « location » regroupe la location courte et la location longue (bouton « Louer »). */
    public const TRANSACTION_LOCATION = 'location';

    private const MESSAGE_PRIX_SANS_TRANSACTION = 'Choisissez Acheter, Louer au mois ou Louer à la nuit pour filtrer par prix.';

    // Recherche publique : aucun droit à vérifier.
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Une case cochée arrive d'une URL en "1", "true" ou "on" : on la convertit en vrai booléen.
     * Une valeur incompréhensible (« peut-etre ») est laissée telle quelle pour que la règle boolean la refuse,
     * au lieu d'être ignorée en silence.
     */
    protected function prepareForValidation(): void
    {
        foreach (self::EQUIPEMENTS as $champ) {
            $valeur = $this->input($champ);
            $booleen = filter_var($valeur, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            if ($valeur !== null && $booleen !== null) {
                $this->merge([$champ => $booleen]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'transaction' => ['nullable', Rule::in([...Bien::TRANSACTIONS, self::TRANSACTION_LOCATION])],
            'ville' => ['nullable', 'string', 'max:100'],
            'quartier' => ['nullable', 'string', 'max:100'],
            'prix_min' => ['nullable', $this->prixAvecUneSeuleUnite(), 'numeric', 'min:0'],
            'prix_max' => ['nullable', $this->prixAvecUneSeuleUnite(), 'numeric', 'min:0', Rule::when($this->filled('prix_min'), 'gte:prix_min')],
            'surface_min' => ['nullable', 'numeric', 'min:0'],
            'surface_max' => ['nullable', 'numeric', 'min:0', Rule::when($this->filled('surface_min'), 'gte:surface_min')],
            'chambres_min' => ['nullable', 'integer', 'between:0,50'],
            'ascenseur' => ['nullable', 'boolean'],
            'parking' => ['nullable', 'boolean'],
            'piscine' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** Refuse un prix si la transaction ne donne pas une seule unité (absente, ou « location » qui mélange nuit et mois). */
    private function prixAvecUneSeuleUnite(): string
    {
        return 'prohibited_unless:transaction,'.implode(',', Bien::TRANSACTIONS);
    }

    public function messages(): array
    {
        return [
            'prix_min.prohibited_unless' => self::MESSAGE_PRIX_SANS_TRANSACTION,
            'prix_max.prohibited_unless' => self::MESSAGE_PRIX_SANS_TRANSACTION,
            'prix_max.gte' => 'Le prix maximum doit être supérieur ou égal au prix minimum.',
            'surface_max.gte' => 'La surface maximum doit être supérieure ou égale à la surface minimum.',
            '*.boolean' => 'Ce filtre accepte seulement oui ou non.',
        ];
    }
}
