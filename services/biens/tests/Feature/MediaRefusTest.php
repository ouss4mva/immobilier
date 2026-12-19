<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreeDesBiens;
use Tests\TestCase;

/**
 * Rôle : vérifie que seules les photos sont acceptées : un plan 2D, une photo 360° ou un modèle .glb
 * reçoivent une erreur 422 (la 3D et le plan 2D ont été abandonnés).
 * Ticket Jira : IMMO-19
 */
class MediaRefusTest extends TestCase
{
    use CreeDesBiens;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('medias.disque'));
    }

    public function test_un_plan_2d_est_refuse_a_l_envoi(): void
    {
        $this->envoyer(UploadedFile::fake()->image('plan.png', 900, 700), 'plan_2d')
            ->assertUnprocessable()
            ->assertJsonPath('errors.type.0', 'Seules les photos sont acceptées (type « photo »).');

        $this->assertRienNEstEnregistre();
    }

    public function test_une_photo_360_est_refusee_a_l_envoi(): void
    {
        $this->envoyer(UploadedFile::fake()->image('panorama.jpg', 4096, 2048), 'photo_360')
            ->assertUnprocessable()
            ->assertJsonPath('errors.type.0', 'Seules les photos sont acceptées (type « photo »).');

        $this->assertRienNEstEnregistre();
    }

    public function test_un_fichier_glb_est_refuse_meme_envoye_comme_photo(): void
    {
        // Un vrai début de fichier .glb (octets « glTF », version 2), lu par son contenu et pas par son nom.
        $chemin = tempnam(sys_get_temp_dir(), 'glb');
        file_put_contents($chemin, 'glTF'.pack('VV', 2, 12));
        $modele = new UploadedFile($chemin, 'maison.glb', 'model/gltf-binary', null, true);

        $this->envoyer($modele, 'photo')
            ->assertUnprocessable()
            ->assertJsonPath('errors.fichier.0', 'Seules les images JPEG, PNG ou WebP sont acceptées.');

        $this->assertRienNEstEnregistre();
    }

    public function test_les_routes_des_modeles_3d_n_existent_plus(): void
    {
        $bien = $this->creerBien(['statut' => 'disponible']);

        $this->getJson("/api/biens/{$bien->id}/modeles-3d")->assertNotFound();
        $this->assertFalse(Schema::hasTable('modeles_3d'));
    }

    private function envoyer(UploadedFile $fichier, string $type): TestResponse
    {
        $bien = $this->creerBien();

        return $this->post(
            "/api/biens/{$bien->id}/medias",
            ['type' => $type, 'fichier' => $fichier],
            $this->entetesPour('agent', 10) + ['Accept' => 'application/json'],
        );
    }

    private function assertRienNEstEnregistre(): void
    {
        $this->assertDatabaseCount('medias', 0);
        $this->assertSame([], Storage::disk(config('medias.disque'))->allFiles());
    }
}
