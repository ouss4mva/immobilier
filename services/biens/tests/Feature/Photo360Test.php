<?php

namespace Tests\Feature;

use App\Models\Bien;
use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreeDesBiens;
use Tests\TestCase;

/**
 * Rôle : teste la photo 360° d'un bien : format, réduction, remplacement, place dans la fiche.
 * Tickets Jira : IMMO-23, IMMO-20
 */
class Photo360Test extends TestCase
{
    use CreeDesBiens;
    use RefreshDatabase;

    private const AGENCE_A = 10;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('medias.disque'));
    }

    public function test_une_photo_360_au_mauvais_format_est_refusee(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $this->envoyer360($bien, UploadedFile::fake()->image('salon.jpg', 1600, 1000))
            ->assertUnprocessable()
            ->assertJsonPath('errors.fichier.0', 'Une photo 360° doit être 2 fois plus large que haute (par exemple 4096 × 2048) : celle-ci fait 1600 × 1000.');

        $this->envoyer360($bien, UploadedFile::fake()->image('vue.png', 2000, 1000))
            ->assertUnprocessable()
            ->assertJsonPath('errors.fichier.0', 'La photo 360° doit être une image JPEG.');

        $this->assertSame(0, Media::count());
    }

    public function test_une_photo_360_de_plus_de_15_mo_est_refusee(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $this->envoyer360($bien, UploadedFile::fake()->create('vue.jpg', 15 * 1024 + 1, 'image/jpeg'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.fichier.0', 'La photo 360° dépasse 15 Mo.');
    }

    public function test_une_photo_360_est_reduite_a_4096_px_de_large(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $this->envoyer360($bien, UploadedFile::fake()->image('vue.jpg', 5000, 2500))
            ->assertCreated()
            ->assertJsonPath('data.type', 'photo_360');

        $taille = getimagesizefromstring(Storage::disk(config('medias.disque'))->get(Media::sole()->chemin));
        $this->assertSame([4096, 2048], [$taille[0], $taille[1]]);
    }

    public function test_une_nouvelle_photo_360_remplace_l_ancienne(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $this->envoyer360($bien, UploadedFile::fake()->image('ancienne.jpg', 2000, 1000))->assertCreated();
        $ancienne = Media::sole();

        $this->envoyer360($bien, UploadedFile::fake()->image('nouvelle.jpg', 2000, 1000))->assertCreated();

        $this->assertSame(1, Media::count());
        $this->assertNotSame($ancienne->id, Media::sole()->id);
        Storage::disk(config('medias.disque'))->assertMissing([$ancienne->chemin, $ancienne->cheminMiniature()]);
    }

    public function test_la_fiche_renvoie_la_photo_360_a_part_de_la_galerie(): void
    {
        $bien = $this->creerBien(self::AGENCE_A, ['statut' => 'disponible']);
        $sansPhoto = $this->creerBien(self::AGENCE_A, ['statut' => 'disponible']);
        $this->envoyer360($bien, UploadedFile::fake()->image('vue.jpg', 2000, 1000))->assertCreated();

        $this->getJson("/api/biens/{$bien->id}", $this->sansJeton())
            ->assertOk()
            ->assertJsonPath('data.photo_360.type', 'photo_360')
            ->assertJsonPath('data.photos', [])
            ->assertJsonPath('data.photo_principale', null);

        $this->getJson("/api/biens/{$sansPhoto->id}", $this->sansJeton())->assertJsonPath('data.photo_360', null);
    }

    public function test_la_photo_360_n_entre_pas_dans_l_ordre_de_la_galerie(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $photo = $bien->medias()->create(['type' => 'photo', 'chemin' => "biens/{$bien->id}/photo.jpg"]);
        $this->envoyer360($bien, UploadedFile::fake()->image('vue.jpg', 2000, 1000))->assertCreated();

        // Le panneau d'IMMO-19 n'envoie que les photos et les plans : la liste doit rester complète sans la 360°.
        $this->patchJson("/api/biens/{$bien->id}/medias/ordre", ['ids' => [$photo->id]], $this->entetesPour('agent', self::AGENCE_A))
            ->assertOk();
    }

    private function envoyer360(Bien $bien, UploadedFile $fichier): TestResponse
    {
        return $this->post(
            "/api/biens/{$bien->id}/medias",
            ['type' => 'photo_360', 'fichier' => $fichier],
            $this->entetesPour('agent', self::AGENCE_A) + ['Accept' => 'application/json'],
        );
    }
}
