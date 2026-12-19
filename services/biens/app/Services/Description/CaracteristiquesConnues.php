<?php

namespace App\Services\Description;

use App\Models\Bien;

/**
 * Rôle : liste les caractéristiques connues d'un bien, la seule chose envoyée à l'IA.
 * Ticket Jira : IMMO-21
 *
 * Jamais le titre, la description actuelle, l'agent, l'adresse, la latitude, la longitude ni une donnée
 * de client. Une valeur inconnue (NULL) est omise. Pas de nombre de pièces : la table n'en a pas.
 */
class CaracteristiquesConnues
{
    private const TRANSACTIONS = [
        'vente' => 'vente',
        'location_longue' => 'location longue durée',
        'location_courte' => 'location courte durée (à la nuit)',
    ];

    private const ETATS = ['neuf' => 'neuf', 'bon_etat' => 'bon état', 'a_renover' => 'à rénover'];

    /** Une ligne « - Libellé : valeur » par caractéristique connue. */
    public function texte(Bien $bien): string
    {
        $bien->loadMissing(['caracteristique', 'localisation']);
        $c = $bien->caracteristique;
        $l = $bien->localisation;

        $lignes = [
            'Type' => str_replace('_', ' ', $bien->type_bien),
            'Transaction' => self::TRANSACTIONS[$bien->transaction] ?? null,
            'Ville' => $l?->ville,
            'Quartier' => $l?->quartier,
            'Surface' => $c?->surface !== null ? rtrim(rtrim((string) $c->surface, '0'), '.').' m²' : null,
            'Chambres' => $c?->nb_chambres,
            'Salles de bain' => $c?->nb_salles_bain,
            'Étage' => $c?->etage,
            'Ascenseur' => $this->ouiNon($c?->ascenseur),
            'Terrasse' => $this->ouiNon($c?->terrasse),
            'Parking' => $this->ouiNon($c?->parking),
            'Jardin' => $this->ouiNon($c?->jardin),
            'Piscine' => $this->ouiNon($c?->piscine),
            'État' => self::ETATS[$c?->etat] ?? null,
            'Ancienneté' => $c?->anciennete,
            'Voyageurs maximum' => $c?->nb_voyageurs_max,
        ];

        $connues = array_filter($lignes, fn ($valeur) => $valeur !== null && $valeur !== '');

        return collect($connues)->map(fn ($valeur, $libelle) => "- {$libelle} : {$valeur}")->implode("\n");
    }

    private function ouiNon(?bool $valeur): ?string
    {
        return $valeur === null ? null : ($valeur ? 'oui' : 'non');
    }
}
