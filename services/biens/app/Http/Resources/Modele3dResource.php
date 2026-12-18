<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rôle : forme JSON d'un modèle 3D renvoyée par l'API (contrat lu par le frontend).
 * Ticket Jira : IMMO-20
 *
 * @mixin \App\Models\Modele3d
 */
class Modele3dResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'statut' => $this->statut,
            'url' => $this->url(),
            'credit' => [
                'auteur' => $this->credit_auteur,
                'licence' => $this->credit_licence,
                'url' => $this->credit_url,
            ],
            'cree_le' => $this->created_at?->toIso8601String(),
        ];
    }
}
