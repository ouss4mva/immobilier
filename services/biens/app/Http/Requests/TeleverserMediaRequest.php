<?php

namespace App\Http\Requests;

use App\Models\Media;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Rôle : valide l'envoi d'une photo (un fichier par requête).
 * Ticket Jira : IMMO-19
 *
 * Seul le type « photo » est accepté : un plan 2D ou un fichier 3D reçoit une erreur 422
 * (la 3D et le plan 2D ont été abandonnés). Le format est reconnu d'après le CONTENU du fichier,
 * pas d'après son nom : un script renommé en .jpg est refusé ici. Le nombre maximal de photos par
 * bien est vérifié par MediaService, au moment d'enregistrer, pour que deux envois simultanés ne
 * dépassent pas la limite.
 */
class TeleverserMediaRequest extends FormRequest
{
    /** Seuls les agents et admins de l'agence peuvent ajouter des photos (403 sinon). */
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
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:'.config('medias.poids_max_ko'),
                $this->pasTropDePixels(...),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Indiquez le type du fichier : « photo ».',
            'type.in' => 'Seules les photos sont acceptées (type « photo »).',
            'fichier.required' => 'Choisissez un fichier.',
            'fichier.file' => 'Le fichier n’a pas été reçu correctement.',
            'fichier.mimetypes' => 'Seules les images JPEG, PNG ou WebP sont acceptées.',
            'fichier.max' => 'Le fichier dépasse 5 Mo.',
        ];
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
}
