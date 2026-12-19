<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenererDescriptionRequest;
use App\Http\Resources\BienResource;
use App\Models\Bien;
use App\Services\BienService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rôle : relance la description automatique d'une annonce (boutons « Réessayer » et « Régénérer »).
 * Ticket Jira : IMMO-21
 */
class DescriptionController extends Controller
{
    public function __construct(private readonly BienService $biens) {}

    /**
     * POST /api/biens/{bien}/description/generer — agents et admins de l'agence, 10 appels par minute.
     * Répond 202 : la description arrive plus tard (statut_description passe de a_generer à redigee ou echec).
     */
    public function generer(GenererDescriptionRequest $request, Bien $bien): JsonResponse
    {
        return (new BienResource($this->biens->relancerDescription($bien)))
            ->response()
            ->setStatusCode(Response::HTTP_ACCEPTED);
    }
}
