<?php

namespace App\Http\Controllers;

use App\Http\Requests\AutourDeMoiRequest;
use App\Http\Requests\RechercheBienRequest;
use App\Http\Resources\BienResource;
use App\Services\AutourDeMoiService;
use App\Services\FiltreBienService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Rôle : reçoit les recherches filtrées (IMMO-17), « autour de moi » et les points de la carte (IMMO-18).
 * Tickets Jira : IMMO-17, IMMO-18, IMMO-19 (photo principale)
 */
class RechercheBienController extends Controller
{
    private const PAR_PAGE = 20;

    /** Au-delà, la carte devient illisible et la réponse lourde : l'interface invite à filtrer. */
    public const POINTS_CARTE_MAX = 500;

    private const RELATIONS = ['caracteristique', 'localisation', 'photoPrincipale'];

    public function __construct(
        private readonly FiltreBienService $filtres,
        private readonly AutourDeMoiService $autourDeMoi,
    ) {}

    /**
     * GET /api/biens/recherche?transaction=location&chambres_min=2&ascenseur=1&…
     * Filtres acceptés : voir RechercheBienRequest. Un paramètre inconnu est ignoré (pas d'erreur 422).
     */
    public function index(RechercheBienRequest $request): AnonymousResourceCollection
    {
        $biens = $this->filtres->rechercher($request->validated())
            ->with(self::RELATIONS)
            ->orderByDesc('id')
            ->paginate(self::PAR_PAGE)
            // Les liens de pagination gardent les filtres (page 2 de la même recherche).
            ->withQueryString();

        return BienResource::collection($biens);
    }

    /**
     * GET /api/biens/autour-de-moi?lat=33.58&lng=-7.63&rayon_km=5
     * Biens en location et disponibles dans le rayon, du plus proche au plus loin, avec distance_km.
     */
    public function autourDeMoi(AutourDeMoiRequest $request): AnonymousResourceCollection
    {
        $biens = $this->autourDeMoi
            ->rechercher($request->latitude(), $request->longitude(), $request->rayonKm())
            ->with(self::RELATIONS)
            ->paginate(self::PAR_PAGE)
            ->withQueryString();

        return BienResource::collection($biens)->additional(['rayon_km' => $request->rayonKm()]);
    }

    /**
     * GET /api/biens/carte?transaction=location&ville=Casablanca&…  (mêmes filtres que /recherche)
     * Liste légère pour les marqueurs : id, titre, prix, latitude, longitude, miniature (photo principale,
     * ou null) ; au plus POINTS_CARTE_MAX, les plus récents d'abord. meta.tronque dit s'il en existe davantage.
     */
    public function carte(RechercheBienRequest $request): JsonResponse
    {
        $biens = $this->filtres->rechercher($request->validated())
            ->select(['id', 'titre', 'prix'])
            ->with(['localisation:bien_id,latitude,longitude', 'photoPrincipale'])
            ->orderByDesc('id')
            ->limit(self::POINTS_CARTE_MAX + 1)
            ->get();

        $points = $biens->take(self::POINTS_CARTE_MAX)
            // Un bien sans localisation n'a pas de place sur la carte.
            ->filter(fn ($bien) => $bien->localisation !== null)
            ->map(fn ($bien) => [
                'id' => $bien->id,
                'titre' => $bien->titre,
                'prix' => $bien->prix,
                'latitude' => $bien->localisation->latitude,
                'longitude' => $bien->localisation->longitude,
                'miniature' => $bien->photoPrincipale?->urlMiniature(),
            ])
            ->values();

        return response()->json([
            'data' => $points,
            'meta' => ['affiches' => $points->count(), 'max' => self::POINTS_CARTE_MAX, 'tronque' => $biens->count() > self::POINTS_CARTE_MAX],
        ]);
    }
}
