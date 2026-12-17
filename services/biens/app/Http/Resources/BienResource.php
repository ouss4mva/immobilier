<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rôle : forme JSON d'une annonce renvoyée par l'API (contrat lu par le frontend).
 * Ticket Jira : IMMO-16
 *
 * prix et surface sont des chaînes décimales ("6500.00") pour ne rien perdre en précision.
 *
 * @mixin \App\Models\Bien
 */
class BienResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'agence_id' => $this->agence_id,
            'agent_id' => $this->agent_id,
            'titre' => $this->titre,
            'description' => $this->description,
            'type_bien' => $this->type_bien,
            'transaction' => $this->transaction,
            'prix' => $this->prix,
            'statut' => $this->statut,
            'caracteristiques' => $this->whenLoaded('caracteristique', fn () => $this->caracteristique?->only([
                'surface', 'nb_chambres', 'nb_salles_bain', 'etage', 'age', 'etat',
                'ascenseur', 'parking', 'piscine', 'jardin', 'securite',
            ])),
            'localisation' => $this->whenLoaded('localisation', fn () => $this->localisation?->only([
                'ville', 'quartier', 'adresse', 'latitude', 'longitude',
            ])),
            'cree_le' => $this->created_at?->toIso8601String(),
            'modifie_le' => $this->updated_at?->toIso8601String(),
        ];
    }
}
