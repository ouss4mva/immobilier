<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rôle : forme JSON d'une annonce renvoyée par l'API (contrat lu par le frontend).
 * Tickets Jira : IMMO-15, IMMO-16, IMMO-18, IMMO-19, IMMO-20
 *
 * Une caractéristique inconnue vaut null (pas 0 ni false) : le frontend ne l'affiche pas.
 * prix et surface sont des chaînes décimales ("6500.00") pour ne rien perdre en précision.
 * distance_km n'apparaît que dans les résultats « autour de moi » (IMMO-18).
 * photo_principale, photos, plans (IMMO-19) et photo_360 (IMMO-20) n'apparaissent que si la requête a chargé les médias.
 *
 * @mixin \App\Models\Bien
 */
class BienResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'source' => $this->source,
            'agence_id' => $this->agence_id,
            'agent_id' => $this->agent_id,
            'titre' => $this->titre,
            'description' => $this->description,
            'mode_description' => $this->mode_description,
            'statut_description' => $this->statut_description,
            'type_bien' => $this->type_bien,
            'transaction' => $this->transaction,
            'prix' => $this->prix,
            'statut' => $this->statut,
            'caracteristiques' => $this->whenLoaded('caracteristique', fn () => $this->caracteristique?->only([
                'surface', 'nb_chambres', 'nb_salles_bain', 'nb_voyageurs_max', 'etage',
                'age', 'anciennete', 'annee_construction', 'etat',
                'ascenseur', 'parking', 'piscine', 'jardin', 'securite', 'terrasse',
            ])),
            'localisation' => $this->whenLoaded('localisation', fn () => $this->localisation?->only([
                'ville', 'quartier', 'adresse', 'latitude', 'longitude',
            ])),
            // IMMO-19 : la photo d'ordre 0 (listes, carte), puis photos et plans dans l'ordre (fiche du bien).
            'photo_principale' => $this->whenLoaded('photoPrincipale', fn () => $this->photoPrincipale
                ? new MediaResource($this->photoPrincipale)
                : null),
            'photos' => $this->whenLoaded('medias', fn () => MediaResource::collection(
                $this->medias->where('type', 'photo')->values(),
            )),
            'plans' => $this->whenLoaded('medias', fn () => MediaResource::collection(
                $this->medias->where('type', 'plan_2d')->values(),
            )),
            // IMMO-20 : la photo 360° du bien (une seule), ou null.
            'photo_360' => $this->whenLoaded('medias', fn () => $this->photo360()),
            'distance_km' => $this->when(
                array_key_exists('distance_km', $this->resource->getAttributes()),
                fn () => (float) $this->resource->getAttribute('distance_km'),
            ),
            'cree_le' => $this->created_at?->toIso8601String(),
            'modifie_le' => $this->updated_at?->toIso8601String(),
        ];
    }

    /** La photo 360° parmi les médias chargés, ou null si le bien n'en a pas. */
    private function photo360(): ?MediaResource
    {
        $photo = $this->medias->firstWhere('type', 'photo_360');

        return $photo ? new MediaResource($photo) : null;
    }
}
