<?php

namespace App\Http\Controllers;

use App\Http\Requests\RechercheBienRequest;
use App\Http\Resources\BienResource;
use App\Services\FiltreBienService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Rôle : reçoit les recherches filtrées (IMMO-17) et, plus tard, « autour de moi » (IMMO-18).
 * Tickets Jira : IMMO-17, IMMO-18
 */
class RechercheBienController extends Controller
{
    private const PAR_PAGE = 20;

    public function __construct(private readonly FiltreBienService $filtres) {}

    /**
     * GET /api/biens/recherche?transaction=location&chambres_min=2&ascenseur=1&…
     * Filtres acceptés : voir RechercheBienRequest. Un paramètre inconnu est ignoré (pas d'erreur 422).
     */
    public function index(RechercheBienRequest $request): AnonymousResourceCollection
    {
        $biens = $this->filtres->rechercher($request->validated())
            ->with(['caracteristique', 'localisation'])
            ->orderByDesc('id')
            ->paginate(self::PAR_PAGE)
            // Les liens de pagination gardent les filtres (page 2 de la même recherche).
            ->withQueryString();

        return BienResource::collection($biens);
    }
}
