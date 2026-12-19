<?php

namespace App\Services;

use App\Models\Bien;
use App\Models\Media;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Rôle : enregistre, réordonne et supprime les photos, plans 2D et photo 360° d'une annonce.
 * Tickets Jira : IMMO-19, IMMO-20 (photo 360°)
 *
 * Chaque image est ré-encodée par EncodageImageService (plus de métadonnées EXIF ni de GPS), sous un nom
 * aléatoire, avec une miniature de 400 px. Photos et plans : 1600 px de large au plus. Photo 360° : 4096 px,
 * une seule par bien (la nouvelle remplace l'ancienne).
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
     * Ajoute une photo ou un plan à la fin de la galerie du bien, ou remplace sa photo 360°.
     * $credit : auteur ou source de la photo (photos de démonstration) ; null pour un envoi de l'agence.
     */
    public function ajouter(Bien $bien, string $type, UploadedFile $fichier, ?string $credit = null): Media
    {
        $largeurMax = $type === 'photo_360' ? config('medias.largeur_max_360') : config('medias.largeur_max');
        [$image, $miniature] = $this->encodage->reencoder($fichier, $largeurMax);
        $chemin = "biens/{$bien->id}/".Str::uuid().'.'.self::EXTENSIONS[$fichier->getMimeType()];

        [$media, $remplacees] = DB::transaction(function () use ($bien, $type, $chemin, $image, $miniature, $credit) {
            // Verrou sur le bien : deux envois simultanés comptent l'un après l'autre et ne dépassent pas la limite.
            Bien::whereKey($bien->id)->lockForUpdate()->first();

            $remplacees = $type === 'photo_360' ? $this->retirerPhoto360($bien) : collect();
            $ordre = $type === 'photo_360' ? 0 : $this->ordreSuivant($bien, $type);

            $this->disque()->put($chemin, $image);
            $this->disque()->put(Media::cheminDeLaMiniature($chemin), $miniature);

            try {
                return [$bien->medias()->create(['type' => $type, 'chemin' => $chemin, 'ordre' => $ordre, 'credit' => $credit]), $remplacees];
            } catch (Throwable $erreur) {
                // Pas de ligne en base : on ne laisse pas de fichiers orphelins.
                $this->supprimerFichiers($chemin);
                throw $erreur;
            }
        });

        // Les fichiers de l'ancienne photo 360° ne sont effacés qu'une fois la nouvelle enregistrée.
        $remplacees->each(fn (Media $ancienne) => $this->supprimerFichiers($ancienne->chemin));

        return $media;
    }

    /**
     * Applique le nouvel ordre : $ids liste tous les médias du bien (déjà vérifié par OrdonnerMediasRequest).
     * Photos et plans sont numérotés séparément, à partir de 0 : la photo d'ordre 0 est la photo principale.
     */
    public function ordonner(Bien $bien, array $ids): void
    {
        DB::transaction(function () use ($bien, $ids) {
            $medias = $bien->medias()->get()->keyBy('id');
            $prochainOrdre = [];

            foreach ($ids as $id) {
                $media = $medias[$id];
                $media->update(['ordre' => $prochainOrdre[$media->type] ?? 0]);
                $prochainOrdre[$media->type] = $media->ordre + 1;
            }
        });
    }

    /** Supprime la ligne, puis les deux fichiers, et resserre l'ordre des médias restants (0, 1, 2…). */
    public function supprimer(Media $media): void
    {
        DB::transaction(function () use ($media) {
            $media->delete();

            Media::query()
                ->where('bien_id', $media->bien_id)
                ->where('type', $media->type)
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

    /** Position du nouveau média en fin de liste ; refuse l'envoi si la limite du type est atteinte. */
    private function ordreSuivant(Bien $bien, string $type): int
    {
        $nombre = $bien->medias()->where('type', $type)->count();
        $maximum = config("medias.maximum_par_bien.{$type}");

        if ($nombre >= $maximum) {
            $quoi = $type === 'photo' ? "{$maximum} photos" : "{$maximum} plans";
            throw ValidationException::withMessages(['fichier' => "Ce bien a déjà {$quoi} : c’est le maximum."]);
        }

        return $nombre;
    }

    /** Retire de la base l'ancienne photo 360° du bien, et la renvoie pour effacer ses fichiers ensuite. */
    private function retirerPhoto360(Bien $bien): Collection
    {
        $anciennes = $bien->medias()->where('type', 'photo_360')->get();
        $anciennes->each(fn (Media $ancienne) => $ancienne->delete());

        return $anciennes;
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
