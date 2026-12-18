<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Rôle : valide la position et le rayon de la recherche « autour de moi ».
 * Ticket Jira : IMMO-18
 *
 * lat et lng sont obligatoires ; rayon_km vaut 5 s'il est absent. Messages en français : le service
 * n'a pas de traduction des messages par défaut de Laravel.
 */
class AutourDeMoiRequest extends FormRequest
{
    public const RAYON_PAR_DEFAUT_KM = 5;

    public const RAYON_MIN_KM = 1;

    public const RAYON_MAX_KM = 50;

    // Recherche publique : aucun droit à vérifier.
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'rayon_km' => ['nullable', 'numeric', 'between:'.self::RAYON_MIN_KM.','.self::RAYON_MAX_KM],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'lat.required' => 'La latitude (lat) est obligatoire.',
            'lat.numeric' => 'La latitude (lat) doit être un nombre.',
            'lat.between' => 'La latitude (lat) doit être comprise entre -90 et 90.',
            'lng.required' => 'La longitude (lng) est obligatoire.',
            'lng.numeric' => 'La longitude (lng) doit être un nombre.',
            'lng.between' => 'La longitude (lng) doit être comprise entre -180 et 180.',
            'rayon_km.numeric' => 'Le rayon (rayon_km) doit être un nombre.',
            'rayon_km.between' => 'Le rayon (rayon_km) doit être compris entre '.self::RAYON_MIN_KM.' et '.self::RAYON_MAX_KM.' km.',
            'page.integer' => 'La page doit être un nombre entier.',
            'page.min' => 'La page doit être supérieure ou égale à 1.',
        ];
    }

    public function latitude(): float
    {
        return (float) $this->validated('lat');
    }

    public function longitude(): float
    {
        return (float) $this->validated('lng');
    }

    public function rayonKm(): float
    {
        return (float) ($this->validated('rayon_km') ?? self::RAYON_PAR_DEFAUT_KM);
    }
}
