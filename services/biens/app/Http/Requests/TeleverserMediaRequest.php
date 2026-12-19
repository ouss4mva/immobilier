<?php

namespace App\Http\Requests;

use App\Models\Media;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Rôle : valide l'envoi d'une photo, d'un plan 2D ou d'une photo 360° (un fichier par requête).
 * Tickets Jira : IMMO-19, IMMO-20 (photo 360°)
 *
 * Le format est reconnu d'après le CONTENU du fichier, pas d'après son nom : un script renommé
 * en .jpg est refusé ici. Le nombre maximal de médias par bien est vérifié par MediaService,
 * au moment d'enregistrer, pour que deux envois simultanés ne dépassent pas la limite.
 */
class TeleverserMediaRequest extends FormRequest
{
    /** Seuls les agents et admins de l'agence peuvent ajouter des médias (403 sinon). */
    public function authorize(): bool
    {
        return Gate::allows('modifier', $this->route('bien'));
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Media::TYPES_TELEVERSABLES)],
            'fichier' => [
                'bail', // s'arrête à la première erreur : inutile de mesurer une image qui n'en est pas une
                'required',
                'file',
                $this->estPhoto360() ? 'mimetypes:image/jpeg' : 'mimetypes:image/jpeg,image/png,image/webp',
                'max:'.config($this->estPhoto360() ? 'medias.poids_max_ko_360' : 'medias.poids_max_ko'),
                $this->estPhoto360() ? $this->formatPanoramique(...) : $this->pasTropDePixels(...),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Indiquez s’il s’agit d’une photo, d’un plan 2D ou d’une photo 360°.',
            'type.in' => 'Le type doit être « photo », « plan_2d » ou « photo_360 ».',
            'fichier.required' => 'Choisissez un fichier.',
            'fichier.file' => 'Le fichier n’a pas été reçu correctement.',
            'fichier.mimetypes' => $this->estPhoto360()
                ? 'La photo 360° doit être une image JPEG.'
                : 'Seules les images JPEG, PNG ou WebP sont acceptées.',
            'fichier.max' => $this->estPhoto360() ? 'La photo 360° dépasse 15 Mo.' : 'Le fichier dépasse 5 Mo.',
        ];
    }

    private function estPhoto360(): bool
    {
        return $this->input('type') === 'photo_360';
    }

    /** Une image de 5 Mo peut cacher des dimensions énormes : on lit sa taille avant de la décoder. */
    private function pasTropDePixels(string $attribut, mixed $fichier, Closure $echec): void
    {
        $taille = @getimagesize($fichier->getRealPath());

        if ($taille === false) {
            $echec('Ce fichier n’est pas une image lisible.');

            return;
        }

        if ($taille[0] * $taille[1] > config('medias.pixels_max')) {
            $echec('L’image est trop grande : 25 mégapixels au maximum.');
        }
    }

    /** Une photo 360° (équirectangulaire) est exactement 2 fois plus large que haute, et pas trop grande à décoder. */
    private function formatPanoramique(string $attribut, mixed $fichier, Closure $echec): void
    {
        $taille = @getimagesize($fichier->getRealPath());

        if ($taille === false) {
            $echec('Ce fichier n’est pas une image lisible.');

            return;
        }

        [$largeur, $hauteur] = $taille;

        if ($largeur !== 2 * $hauteur) {
            $echec("Une photo 360° doit être 2 fois plus large que haute (par exemple 4096 × 2048) : celle-ci fait {$largeur} × {$hauteur}.");
        } elseif ($largeur > config('medias.largeur_max_envoi_360')) {
            $echec('La photo 360° est trop grande : 8192 × 4096 au maximum.');
        }
    }
}
