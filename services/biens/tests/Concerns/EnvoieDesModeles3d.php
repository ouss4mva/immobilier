<?php

namespace Tests\Concerns;

use App\Models\Bien;
use App\Models\Modele3d;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * Rôle : aides des tests des modèles 3D : envoyer un .glb, créer un modèle déjà enregistré.
 * Tickets Jira : IMMO-23, IMMO-20
 *
 * La classe de test qui l'utilise définit AGENCE, l'agence de l'application (claim agence_id du jeton).
 */
trait EnvoieDesModeles3d
{
    /** Le vrai petit modèle de test (une maison, 2,5 Ko), sous le nom donné. */
    protected function fichierGlb(string $nom = 'maison-client.glb'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nom, file_get_contents(base_path('tests/fixtures/maison.glb')));
    }

    /** POST /api/biens/{bien}/modeles-3d avec un crédit valide, que $champs peut modifier. */
    protected function envoyerModele(Bien $bien, ?UploadedFile $fichier, array $champs = [], ?array $entetes = null): TestResponse
    {
        $donnees = array_filter($champs + [
            'type' => 'interieur',
            'fichier' => $fichier,
            'credit_auteur' => 'Studio Atlas',
            'credit_licence' => 'CC-BY',
            'credit_url' => 'https://sketchfab.com/3d-models/maison',
        ], fn ($valeur) => $valeur !== null);

        return $this->post(
            "/api/biens/{$bien->id}/modeles-3d",
            $donnees,
            ($entetes ?? $this->entetesPour('agent', self::AGENCE)) + ['Accept' => 'application/json'],
        );
    }

    /** Un modèle déjà enregistré, avec son fichier sur le faux disque. */
    protected function creerModele(Bien $bien, string $type = 'interieur', string $statut = 'a_valider'): Modele3d
    {
        $chemin = "biens/{$bien->id}/".Str::uuid().'.glb';
        Storage::disk(config('modeles3d.disque'))->put($chemin, 'glTF');

        return $bien->modeles3d()->create([
            'type' => $type,
            'statut' => $statut,
            'fichier_glb' => $chemin,
            'credit_auteur' => 'Studio Atlas',
            'credit_licence' => 'CC0',
        ]);
    }
}
