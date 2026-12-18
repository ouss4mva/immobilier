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
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Exceptions\DecoderException;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\EncoderInterface;
use Throwable;

/**
 * Rôle : enregistre, réordonne et supprime les photos et plans 2D d'une annonce.
 * Ticket Jira : IMMO-19
 *
 * Chaque image envoyée est décodée puis ré-encodée : le fichier enregistré ne contient plus rien
 * du fichier d'origine (ni métadonnées EXIF, dont la position GPS du téléphone, ni code caché).
 * Elle est réduite à 1600 px de large au plus, avec une miniature de 400 px, sous un nom aléatoire.
 */
class MediaService
{
    /** Extension du fichier enregistré, selon le format reconnu : on garde le format d'origine. */
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private readonly ImageManager $images;

    public function __construct()
    {
        $this->images = new ImageManager(Driver::class);
    }

    /** Ajoute une photo ou un plan à la fin de la galerie du bien. */
    public function ajouter(Bien $bien, string $type, UploadedFile $fichier): Media
    {
        $format = $fichier->getMimeType();
        [$image, $miniature] = $this->reencoder($fichier, $this->encodeur($format));
        $chemin = "biens/{$bien->id}/".Str::uuid().'.'.self::EXTENSIONS[$format];

        return DB::transaction(function () use ($bien, $type, $chemin, $image, $miniature) {
            // Verrou sur le bien : deux envois simultanés comptent l'un après l'autre et ne dépassent pas la limite.
            Bien::whereKey($bien->id)->lockForUpdate()->first();

            $nombre = $bien->medias()->where('type', $type)->count();
            $this->verifierLimite($type, $nombre);

            $this->disque()->put($chemin, $image);
            $this->disque()->put(Media::cheminDeLaMiniature($chemin), $miniature);

            try {
                return $bien->medias()->create(['type' => $type, 'chemin' => $chemin, 'ordre' => $nombre]);
            } catch (Throwable $erreur) {
                // Pas de ligne en base : on ne laisse pas de fichiers orphelins.
                $this->supprimerFichiers($chemin);
                throw $erreur;
            }
        });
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

    /** @return array{0: string, 1: string} l'image (1600 px au plus) et sa miniature (400 px), encodées */
    private function reencoder(UploadedFile $fichier, EncoderInterface $encodeur): array
    {
        try {
            $image = $this->images->decodePath($fichier->getRealPath());
        } catch (DecoderException) {
            throw ValidationException::withMessages(['fichier' => 'Ce fichier n’est pas une image lisible.']);
        }

        $grande = (string) $image->scaleDown(width: config('medias.largeur_max'))->encode($encodeur);
        $petite = (string) $image->scaleDown(width: config('medias.largeur_miniature'))->encode($encodeur);

        return [$grande, $petite];
    }

    /** strip: true retire les métadonnées (EXIF, GPS…) du fichier produit. */
    private function encodeur(string $format): EncoderInterface
    {
        return match ($format) {
            'image/jpeg' => new JpegEncoder(quality: 85, strip: true),
            'image/png' => new PngEncoder(strip: true),
            'image/webp' => new WebpEncoder(quality: 85, strip: true),
        };
    }

    private function verifierLimite(string $type, int $nombreActuel): void
    {
        $maximum = config("medias.maximum_par_bien.{$type}");

        if ($nombreActuel >= $maximum) {
            $quoi = $type === 'photo' ? "{$maximum} photos" : "{$maximum} plans";
            throw ValidationException::withMessages(['fichier' => "Ce bien a déjà {$quoi} : c’est le maximum."]);
        }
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
