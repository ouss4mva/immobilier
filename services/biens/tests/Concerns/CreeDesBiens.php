<?php

namespace Tests\Concerns;

use App\Models\Bien;

/**
 * Rôle : crée en base, pour les tests, un bien complet (caractéristiques + localisation).
 * Tickets Jira : IMMO-23, IMMO-16, IMMO-17, IMMO-15 (une seule agence : pas d'agence à donner)
 */
trait CreeDesBiens
{
    protected function creerBien(array $bien = [], array $caracteristiques = [], array $localisation = []): Bien
    {
        $modele = new Bien($bien + [
            'titre' => 'Appartement 3 pièces',
            'type_bien' => 'appartement',
            'transaction' => 'location_longue',
            'prix' => 6500,
        ]);
        $modele->save();

        $modele->caracteristique()->create($caracteristiques + ['surface' => 85, 'nb_chambres' => 2, 'nb_salles_bain' => 1]);
        $modele->localisation()->create($localisation + ['ville' => 'Casablanca', 'latitude' => 33.5850, 'longitude' => -7.6320]);

        return $modele;
    }
}
