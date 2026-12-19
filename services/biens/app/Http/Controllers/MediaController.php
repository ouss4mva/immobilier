<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrdonnerMediasRequest;
use App\Http\Requests\TeleverserMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Bien;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rôle : reçoit l'ajout, le réordonnancement et la suppression des photos et plans 2D, et sert leurs fichiers.
 * Tickets Jira : IMMO-19, IMMO-20 (photo 360°, fichiers .glb)
 */
class MediaController extends Controller
{
    public function __construct(private readonly MediaService $medias) {}

    /** POST /api/biens/{bien}/medias (multipart : fichier, type) — agents et admins de l'agence seulement. */
    public function store(TeleverserMediaRequest $request, Bien $bien): JsonResponse
    {
        $media = $this->medias->ajouter($bien, $request->validated('type'), $request->file('fichier'));

        return (new MediaResource($media))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /** PATCH /api/biens/{bien}/medias/ordre  { "ids": [5, 3, 8] } — renvoie les médias dans leur nouvel ordre. */
    public function ordonner(OrdonnerMediasRequest $request, Bien $bien): AnonymousResourceCollection
    {
        $this->medias->ordonner($bien, $request->validated('ids'));

        return MediaResource::collection($bien->medias()->get());
    }

    /** DELETE /api/biens/{bien}/medias/{media} */
    public function destroy(Bien $bien, Media $media): Response
    {
        // Le média doit appartenir au bien de l'adresse : sinon, on ne révèle rien (404).
        abort_unless($media->bien_id === $bien->id, Response::HTTP_NOT_FOUND);
        Gate::authorize('modifier', $bien);

        $this->medias->supprimer($media);

        return response()->noContent();
    }

    /**
     * GET /api/biens/fichiers/biens/12/<uuid>.jpg (ou .glb) — public. La route n'accepte que des noms produits
     * par MediaService et Modele3dService (voir routes/api.php) : impossible de demander un autre fichier.
     * Un nom ne sert qu'une fois, le navigateur peut donc garder le fichier en cache un an.
     */
    public function fichier(string $chemin): StreamedResponse
    {
        $disque = Storage::disk(config('medias.disque'));
        abort_unless($disque->exists($chemin), Response::HTTP_NOT_FOUND);

        $entetes = [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ];

        // Un .glb n'a pas de type reconnu à coup sûr par son contenu : on donne le type officiel (IMMO-20).
        if (str_ends_with($chemin, '.glb')) {
            $entetes['Content-Type'] = 'model/gltf-binary';
        }

        return $disque->response($chemin, null, $entetes);
    }
}
