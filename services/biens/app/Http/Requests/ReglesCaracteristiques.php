<?php

namespace App\Http\Requests;

use App\Models\Caracteristique;
use Illuminate\Validation\Rule;

/**
 * Rôle : règles de validation des caractéristiques d'un bien, partagées par la création et la modification.
 * Tickets Jira : IMMO-15, IMMO-16
 *
 * Un bien saisi par l'agence a les mêmes attributs que les biens de démonstration (CSV biens_demo_maroc.csv).
 * Tout est facultatif sauf la surface : une information absente reste null (« non renseigné »).
 */
final class ReglesCaracteristiques
{
    /** Règles pour la création ; en modification, chaque champ devient facultatif (« sometimes »). */
    public static function pour(bool $modification = false): array
    {
        $regles = [];
        foreach (self::regles() as $champ => $regle) {
            $regles["caracteristiques.{$champ}"] = $modification ? ['sometimes', ...$regle] : $regle;
        }

        return $regles;
    }

    /** Règles de chaque caractéristique, sans le préfixe « caracteristiques. ». */
    private static function regles(): array
    {
        $regles = [
            'surface' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999.99'],
            'nb_chambres' => ['nullable', 'integer', 'between:0,50'],
            'nb_salles_bain' => ['nullable', 'integer', 'between:0,50'],
            'nb_voyageurs_max' => ['nullable', 'integer', 'between:1,50'],
            'etage' => ['nullable', 'integer', 'between:-5,120'],
            'age' => ['nullable', 'integer', 'between:0,1000'],
            'anciennete' => ['nullable', Rule::in(Caracteristique::ANCIENNETES)],
            'annee_construction' => ['nullable', 'integer', 'between:1800,'.date('Y')],
            'etat' => ['nullable', Rule::in(Caracteristique::ETATS)],
        ];

        foreach (Caracteristique::EQUIPEMENTS as $equipement) {
            $regles[$equipement] = ['nullable', 'boolean'];
        }

        return $regles;
    }
}
