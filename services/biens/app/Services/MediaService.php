<?php

namespace App\Services;

use App\Models\Bien;
use App\Models\Media;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Rôle : enregistre, réordonne et supprime les photos d'une annonce.
 * Ticket Jira : IMMO-19
 *
 * Chaque image est ré-encodée par EncodageImageService (plus de métadonnées EXIF ni de GPS), sous un nom
 * aléatoire, en 1600 px de large au plus, avec une miniature de 400 px.
 */
class MediaService
{
    /** Extension du fichier enregistré, selon le format reconnu : on garde le format d'origine. */
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(private readonly EncodageImageService $encodage) {}

    /**
     * Ajoute une photo à la fin de la galerie du bien.
     * $credit : auteur ou source de la photo (photos de démonstration) ; null pour un envoi de l'agence.
     */
    public function ajouter(Bien $bien, string $type, UploadedFile $fichier, ?string $credit = null): Media
    {
        [$image, $miniature] = $this->encodage->reencoder($fichier, config('medias.largeur_max'));
        $chemin = "biens/{$bien->id}/".Str::uuid().'.'.self::EXTENSIONS[$fichier->getMimeType()];

        return DB::transaction(function () use ($bien, $type, $chemin, $image, $miniature, $credit) {
            // Verrou sur le bien : deux envois simultanés comptent l'un après l'autre et ne dépassent pas la limite.
            Bien::whereKey($bien->id)->lockForUpdate()->first();

            $ordre = $this->ordreSuivant($bien);

            $this->disque()->put($chemin, $image);
            $this->disque()->put(Media::cheminDeLaMiniature($chemin), $miniature);

            try {
                return $bien->medias()->create(['type' => $type, 'chemin' => $chemin, 'ordre' => $ordre, 'credit' => $credit]);
            } catch (Throwable $erreur) {
                // Pas de ligne en base : on ne laisse pas de fichiers orphelins.
                $this->supprimerFichiers($chemin);
                throw $erreur;
            }
        });
    }

    /**
     * Applique le nouvel ordre : $ids liste toutes les photos du bien (déjà vérifié par OrdonnerMediasRequest).
     * Les photos sont numérotées à partir de 0 : la photo d'ordre 0 est la photo principale.
     */
    public function ordonner(Bien $bien, array $ids): void
    {
        DB::transaction(function () use ($bien, $ids) {
            $medias = $bien->medias()->get()->keyBy('id');

            foreach (array_values($ids) as $position => $id) {
                $medias[$id]->update(['ordre' => $position]);
            }
        });
    }

    /** Supprime la ligne, puis les deux fichiers, et resserre l'ordre des photos restantes (0, 1, 2…). */
    public function supprimer(Media $media): void
    {
        DB::transaction(function () use ($media) {
            $media->delete();

            Media::query()
                ->where('bien_id', $media->bien_id)
                ->orderBy('ordre')
                ->get()
                ->each(fn (Media $restant, int $position) => $restant->update(['ordre' => $position]));
        });

        $this->supprimerFichiers($media->chemin);
    }

    /** Appelé à la suppression d'un bien : la base efface les lignes medias, ceci efface les fichiers. */
    public function supprimerTousLesFichiers(int $bienId): void
    {
        $this->disque()->deleteDirectory("biens/{$bienId}");
    }

    /** Position de la nouvelle photo en fin de liste ; refuse l'envoi si le bien a déjà le maximum de photos. */
    private function ordreSuivant(Bien $bien): int
    {
        $nombre = $bien->medias()->count();
        $maximum = config('medias.maximum_photos');

        if ($nombre >= $maximum) {
            throw ValidationException::withMessages(['fichier' => "Ce bien a déjà {$maximum} photos : c’est le maximum."]);
        }

        return $nombre;
    }

    private function supprimerFichiers(string $chemin): void
    {
        $this->disque()->delete([$chemin, Media::cheminDeLaMiniature($chemin)]);
    }

    private function disque(): Filesystem
    {
        return Storage::disk(config('medias.disque'));
    }
}
