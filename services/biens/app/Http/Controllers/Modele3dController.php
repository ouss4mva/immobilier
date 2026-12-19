<?php

namespace App\Http\Controllers;

use App\Http\Requests\AjouterModele3dRequest;
use App\Http\Resources\Modele3dResource;
use App\Models\Bien;
use App\Models\Modele3d;
use App\Services\Modele3dService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rôle : reçoit l'envoi, la publication et la suppression des vues 3D intérieure et extérieure, et les liste.
 * Ticket Jira : IMMO-20
 */
class Modele3dController extends Controller
{
    public function __construct(private readonly Modele3dService $modeles) {}

    /** GET /api/biens/{bien}/modeles-3d — public : les visiteurs ne voient que les modèles publiés. */
    public function index(Bien $bien): AnonymousResourceCollection
    {
        abort_if(Gate::denies('voir', $bien), Response::HTTP_NOT_FOUND);

        return Modele3dResource::collection($this->modeles->lister($bien, Gate::allows('modifier', $bien)));
    }

    /** POST /api/biens/{bien}/modeles-3d (multipart : fichier, type, credit_*) — agents et admins de l'agence seulement. */
    public function store(AjouterModele3dRequest $request, Bien $bien): JsonResponse
    {
        $modele = $this->modeles->ajouter(
            $bien,
            $request->validated('type'),
            $request->file('fichier'),
            $request->safe()->only(['credit_auteur', 'credit_licence', 'credit_url']),
        );

        return (new Modele3dResource($modele))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /** PATCH /api/biens/{bien}/modeles-3d/{modele}/publier */
    public function publier(Bien $bien, Modele3d $modele): Modele3dResource
    {
        $this->verifierAcces($bien, $modele);

        return new Modele3dResource($this->modeles->publier($modele));
    }

    /** PATCH /api/biens/{bien}/modeles-3d/{modele}/depublier */
    public function depublier(Bien $bien, Modele3d $modele): Modele3dResource
    {
        $this->verifierAcces($bien, $modele);

        return new Modele3dResource($this->modeles->depublier($modele));
    }

    /** DELETE /api/biens/{bien}/modeles-3d/{modele} — supprime la ligne et le fichier. */
    public function destroy(Bien $bien, Modele3d $modele): Response
    {
        $this->verifierAcces($bien, $modele);

        $this->modeles->supprimer($modele);

        return response()->noContent();
    }

    /** Le modèle doit appartenir au bien de l'adresse (404 sinon), et le bien à l'agence (403 sinon). */
    private function verifierAcces(Bien $bien, Modele3d $modele): void
    {
        abort_unless($modele->bien_id === $bien->id, Response::HTTP_NOT_FOUND);
        Gate::authorize('modifier', $bien);
    }
}
