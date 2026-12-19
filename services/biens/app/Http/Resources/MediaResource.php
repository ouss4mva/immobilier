<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rôle : forme JSON d'une photo ou d'un plan 2D (contrat lu par le frontend).
 * Ticket Jira : IMMO-19 (credit : photos de démonstration)
 *
 * url et miniature sont relatives au site (/api/biens/fichiers/…) : elles marchent derrière
 * le proxy de Vite comme derrière la gateway Traefik.
 *
 * @mixin \App\Models\Media
 */
class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'url' => $this->url(),
            'miniature' => $this->urlMiniature(),
            'ordre' => $this->ordre,
            'credit' => $this->credit,
        ];
    }
}
