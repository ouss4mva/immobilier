<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreerBienRequest;
use App\Http\Requests\ModifierBienRequest;
use App\Http\Resources\BienResource;
use App\Models\Bien;
use App\Services\BienService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Rôle : reçoit la création, la lecture, la modification et la suppression des annonces.
 * Tickets Jira : IMMO-16, IMMO-19 (photo principale dans les listes, médias sur la fiche)
 */
class BienController extends Controller
{
    private const PAR_PAGE = 20;

    private const RELATIONS = ['caracteristique', 'localisation', 'photoPrincipale'];

    public function __construct(private readonly BienService $biens) {}

    /** Catalogue public : uniquement les biens disponibles, les plus récents d'abord. Les filtres arrivent avec IMMO-17. */
    public function index(): AnonymousResourceCollection
    {
        $biens = Bien::query()
            ->where('statut', 'disponible')
            ->with(self::RELATIONS)
            ->orderByDesc('id')
            ->paginate(self::PAR_PAGE);

        return BienResource::collection($biens);
    }

    /** Tous les biens de l'agence connectée, brouillons compris. */
    public function mesBiens(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('listerMesBiens', Bien::class);

        $biens = Bien::query()
            ->where('agence_id', $request->user()->agenceId)
            ->with(self::RELATIONS)
            ->orderByDesc('id')
            ->paginate(self::PAR_PAGE);

        return BienResource::collection($biens);
    }

    /** Un brouillon d'une autre agence répond 404 : on ne révèle pas son existence. */
    public function show(Bien $bien): BienResource
    {
        abort_if(Gate::denies('voir', $bien), Response::HTTP_NOT_FOUND);

        // La fiche renvoie aussi toutes les photos et tous les plans (IMMO-19).
        return new BienResource($bien->load([...self::RELATIONS, 'medias']));
    }

    public function store(CreerBienRequest $request): JsonResponse
    {
        $bien = $this->biens->creer($request->user(), $request->validated());

        return (new BienResource($bien))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(ModifierBienRequest $request, Bien $bien): BienResource
    {
        return new BienResource($this->biens->modifier($bien, $request->validated()));
    }

    public function destroy(Bien $bien): Response
    {
        Gate::authorize('supprimer', $bien);

        $this->biens->supprimer($bien);

        return response()->noContent();
    }
}
