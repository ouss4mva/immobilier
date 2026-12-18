<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Exceptions\DecoderException;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\EncoderInterface;

/**
 * Rôle : ré-encode une image envoyée (photo, plan, photo 360°) en une grande version et une miniature.
 * Tickets Jira : IMMO-19, IMMO-20
 *
 * L'image est décodée puis ré-encodée : le fichier produit ne contient plus rien du fichier d'origine
 * (ni métadonnées EXIF, dont la position GPS du téléphone, ni code caché). Le format est gardé.
 */
class EncodageImageService
{
    private readonly ImageManager $images;

    public function __construct()
    {
        $this->images = new ImageManager(Driver::class);
    }

    /**
     * Renvoie l'image réduite à $largeurMax pixels de large au plus, et sa miniature, encodées.
     *
     * @return array{0: string, 1: string}
     */
    public function reencoder(UploadedFile $fichier, int $largeurMax): array
    {
        $encodeur = $this->encodeur($fichier->getMimeType());

        try {
            $image = $this->images->decodePath($fichier->getRealPath());
        } catch (DecoderException) {
            throw ValidationException::withMessages(['fichier' => 'Ce fichier n’est pas une image lisible.']);
        }

        $grande = (string) $image->scaleDown(width: $largeurMax)->encode($encodeur);
        $miniature = (string) $image->scaleDown(width: config('medias.largeur_miniature'))->encode($encodeur);

        return [$grande, $miniature];
    }

    /** Encodeur du même format que l'image reçue ; strip: true retire les métadonnées (EXIF, GPS…). */
    private function encodeur(string $format): EncoderInterface
    {
        return match ($format) {
            'image/jpeg' => new JpegEncoder(quality: 85, strip: true),
            'image/png' => new PngEncoder(strip: true),
            'image/webp' => new WebpEncoder(quality: 85, strip: true),
        };
    }
}
