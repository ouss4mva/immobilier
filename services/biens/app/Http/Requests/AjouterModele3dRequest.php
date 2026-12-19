<?php

namespace App\Http\Requests;

use App\Models\Modele3d;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Rôle : valide l'envoi d'un modèle 3D (.glb) et du crédit de son auteur.
 * Ticket Jira : IMMO-20
 *
 * Le format est reconnu d'après le CONTENU : un fichier glTF binaire commence toujours
 * par les 4 octets « glTF ». Un autre fichier renommé en .glb est refusé.
 */
class AjouterModele3dRequest extends FormRequest
{
    /** Seuls les agents et admins de l'agence peuvent ajouter un modèle (403 sinon). */
    public function authorize(): bool
    {
        return Gate::allows('modifier', $this->route('bien'));
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Modele3d::TYPES)],
            'fichier' => [
                'bail', // s'arrête à la première erreur : inutile de lire un fichier trop lourd
                'required',
                'file',
                'max:'.config('modeles3d.poids_max_ko'),
                $this->commenceParGltf(...),
            ],
            'credit_auteur' => ['required', 'string', 'max:255'],
            'credit_licence' => ['required', Rule::in(config('modeles3d.licences'))],
            'credit_url' => ['nullable', 'url:http,https', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Indiquez s’il s’agit d’une vue intérieure ou extérieure.',
            'type.in' => 'Le type doit être « interieur » ou « exterieur ».',
            'fichier.required' => 'Choisissez un fichier .glb.',
            'fichier.file' => 'Le fichier n’a pas été reçu correctement.',
            'fichier.max' => 'Le fichier dépasse 30 Mo.',
            'credit_auteur.required' => 'Indiquez l’auteur du modèle.',
            'credit_auteur.max' => 'Le nom de l’auteur ne doit pas dépasser 255 caractères.',
            'credit_licence.required' => 'Choisissez la licence du modèle.',
            'credit_licence.in' => 'Licence acceptée : CC0, CC-BY ou « propre ».',
            'credit_url.url' => 'Le lien doit être une adresse web (http ou https).',
            'credit_url.max' => 'Le lien ne doit pas dépasser 500 caractères.',
        ];
    }

    /** Lit les 4 premiers octets du fichier : un vrai .glb commence par « glTF ». */
    private function commenceParGltf(string $attribut, mixed $fichier, Closure $echec): void
    {
        $flux = fopen($fichier->getRealPath(), 'rb');
        $debut = fread($flux, 4);
        fclose($flux);

        if ($debut !== 'glTF') {
            $echec('Ce fichier n’est pas un modèle 3D .glb valide.');
        }
    }
}
