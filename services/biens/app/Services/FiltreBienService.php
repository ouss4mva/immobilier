<?php

namespace App\Services;

use App\Http\Requests\RechercheBienRequest;
use App\Models\Bien;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rôle : construit la requête du catalogue public à partir des filtres de recherche.
 * Ticket Jira : IMMO-17
 *
 * Seuls les biens disponibles sont cherchés. Les filtres se combinent (ET) et s'appuient sur les index
 * de biens_db : (statut, transaction, prix) sur biens, (nb_chambres, surface) sur caracteristiques,
 * (ville, quartier) sur localisations.
 */
class FiltreBienService
{
    /**
     * @param  array<string, mixed>  $filtres  filtres déjà validés par RechercheBienRequest
     * @return Builder<Bien>
     */
    public function rechercher(array $filtres): Builder
    {
        $requete = Bien::query()->where('statut', 'disponible');

        $this->filtrerTransaction($requete, $filtres['transaction'] ?? null);
        $this->filtrerIntervalle($requete, 'prix', $filtres['prix_min'] ?? null, $filtres['prix_max'] ?? null);

        $caracteristiques = $this->filtresCaracteristiques($filtres);
        if ($caracteristiques !== []) {
            $requete->whereHas('caracteristique', function (Builder $q) use ($caracteristiques) {
                foreach ($caracteristiques as $appliquer) {
                    $appliquer($q);
                }
            });
        }

        $ville = $filtres['ville'] ?? null;
        $quartier = $filtres['quartier'] ?? null;
        if ($ville !== null || $quartier !== null) {
            // La collation utf8mb4_unicode_ci ignore la casse et les accents : « maarif » trouve « Maârif ».
            $requete->whereHas('localisation', function (Builder $q) use ($ville, $quartier) {
                $q->when($ville !== null, fn (Builder $q) => $q->where('ville', $ville))
                    ->when($quartier !== null, fn (Builder $q) => $q->where('quartier', $quartier));
            });
        }

        return $requete;
    }

    private function filtrerTransaction(Builder $requete, ?string $transaction): void
    {
        if ($transaction === RechercheBienRequest::TRANSACTION_LOCATION) {
            $requete->whereIn('transaction', ['location_courte', 'location_longue']);
        } elseif ($transaction !== null) {
            $requete->where('transaction', $transaction);
        }
    }

    private function filtrerIntervalle(Builder $requete, string $colonne, mixed $min, mixed $max): void
    {
        $requete->when($min !== null, fn (Builder $q) => $q->where($colonne, '>=', $min))
            ->when($max !== null, fn (Builder $q) => $q->where($colonne, '<=', $max));
    }

    /** @return list<callable(Builder): void> */
    private function filtresCaracteristiques(array $filtres): array
    {
        $filtresActifs = [];

        if (($filtres['surface_min'] ?? null) !== null || ($filtres['surface_max'] ?? null) !== null) {
            $filtresActifs[] = fn (Builder $q) => $this->filtrerIntervalle($q, 'surface', $filtres['surface_min'] ?? null, $filtres['surface_max'] ?? null);
        }

        if (($filtres['chambres_min'] ?? null) !== null) {
            $filtresActifs[] = fn (Builder $q) => $q->where('nb_chambres', '>=', $filtres['chambres_min']);
        }

        foreach (RechercheBienRequest::EQUIPEMENTS as $equipement) {
            if (($filtres[$equipement] ?? false) === true) {
                $filtresActifs[] = fn (Builder $q) => $q->where($equipement, true);
            }
        }

        return $filtresActifs;
    }
}
