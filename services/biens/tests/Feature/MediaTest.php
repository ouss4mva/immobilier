<?php

namespace Tests\Feature;

use App\Models\Bien;
use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreeDesBiens;
use Tests\TestCase;

/**
 * Rôle : teste la galerie de photos et le plan 2D (envoi, limites, ordre, suppression, sécurité).
 * Tickets Jira : IMMO-23, IMMO-19
 *
 * Les fichiers sont écrits sur un faux disque (Storage::fake) : rien n'est écrit dans storage/.
 */
class MediaTest extends TestCase
{
    use CreeDesBiens;
    use RefreshDatabase;

    private const AGENCE_A = 10;

    private const AGENCE_B = 20;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('medias.disque'));
    }

    // ---------------------------------------------------------------- envoi

    public function test_l_agence_proprietaire_envoie_une_photo_reduite_avec_sa_miniature(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $reponse = $this->envoyer($bien, UploadedFile::fake()->image('vacances-maison.jpg', 2400, 1600))
            ->assertCreated()
            ->assertJsonPath('data.type', 'photo')
            ->assertJsonPath('data.ordre', 0);

        $media = Media::sole();
        $this->assertSame($bien->id, $media->bien_id);
        $this->assertMatchesRegularExpression("#^biens/{$bien->id}/[0-9a-f-]{36}\.jpg$#", $media->chemin);
        $this->assertStringNotContainsString('vacances', $media->chemin, 'Le nom d’origine ne doit jamais être gardé.');
        $this->assertSame('/api/biens/fichiers/'.$media->chemin, $reponse->json('data.url'));

        $this->assertSame([1600, 1067], $this->dimensions($media->chemin));
        $this->assertSame([400, 267], $this->dimensions($media->cheminMiniature()));
    }

    public function test_un_plan_png_est_accepte_et_reste_en_png(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $this->envoyer($bien, UploadedFile::fake()->image('plan.png', 900, 700), 'plan_2d')->assertCreated();

        $this->assertStringEndsWith('.png', Media::sole()->chemin);
    }

    public function test_sans_jeton_l_envoi_renvoie_401(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $this->envoyer($bien, UploadedFile::fake()->image('photo.jpg'), entetes: $this->sansJeton())->assertUnauthorized();
    }

    public function test_une_autre_agence_ne_peut_rien_envoyer_403(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $this->envoyer($bien, UploadedFile::fake()->image('photo.jpg'), entetes: $this->entetesPour('agent', self::AGENCE_B))
            ->assertForbidden();

        $this->assertSame(0, Media::count());
        $this->assertSame([], Storage::disk(config('medias.disque'))->allFiles());
    }

    // ---------------------------------------------------------------- validation

    public function test_un_mauvais_type_est_refuse(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $this->envoyer($bien, UploadedFile::fake()->image('anim.gif'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.fichier.0', 'Seules les images JPEG, PNG ou WebP sont acceptées.');

        $this->envoyer($bien, UploadedFile::fake()->image('photo.jpg'), 'video')
            ->assertUnprocessable()
            ->assertJsonPath('errors.type.0', 'Le type doit être « photo », « plan_2d » ou « photo_360 ».');
    }

    public function test_un_script_renomme_en_jpg_est_refuse(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        // Un vrai fichier envoyé (pas UploadedFile::fake(), qui déduirait le type du nom « .jpg ») :
        // comme en production, le type est lu dans le contenu, et c'est du PHP.
        $chemin = tempnam(sys_get_temp_dir(), 'script');
        file_put_contents($chemin, '<?php system($_GET["commande"]); ?>');
        $script = new UploadedFile($chemin, 'photo.jpg', 'image/jpeg', null, true);

        $this->envoyer($bien, $script)
            ->assertUnprocessable()
            ->assertJsonPath('errors.fichier.0', 'Seules les images JPEG, PNG ou WebP sont acceptées.');

        $this->assertSame([], Storage::disk(config('medias.disque'))->allFiles());
    }

    public function test_un_fichier_de_plus_de_5_mo_est_refuse(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $lourd = UploadedFile::fake()->image('lourde.jpg')->size(5 * 1024 + 1);

        $this->envoyer($bien, $lourd)
            ->assertUnprocessable()
            ->assertJsonPath('errors.fichier.0', 'Le fichier dépasse 5 Mo.');
    }

    public function test_un_bien_ne_depasse_pas_20_photos_ni_5_plans(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $this->creerMedias($bien, 'photo', 20);
        $this->creerMedias($bien, 'plan_2d', 5);

        $this->envoyer($bien, UploadedFile::fake()->image('photo.jpg'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.fichier.0', 'Ce bien a déjà 20 photos : c’est le maximum.');

        $this->envoyer($bien, UploadedFile::fake()->image('plan.png'), 'plan_2d')
            ->assertUnprocessable()
            ->assertJsonPath('errors.fichier.0', 'Ce bien a déjà 5 plans : c’est le maximum.');

        $this->assertSame(25, Media::count());
    }

    public function test_les_metadonnees_exif_et_la_position_gps_sont_supprimees(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $avecGps = $this->jpegAvecPositionGps();
        $this->assertStringContainsString("Exif\0\0", $avecGps, 'Le fichier de départ doit bien contenir un bloc EXIF.');

        $this->envoyer($bien, UploadedFile::fake()->createWithContent('photo.jpg', $avecGps))->assertCreated();

        $disque = Storage::disk(config('medias.disque'));
        foreach ([Media::sole()->chemin, Media::sole()->cheminMiniature()] as $chemin) {
            $this->assertStringNotContainsString('Exif', $disque->get($chemin), "{$chemin} contient encore des métadonnées EXIF.");
        }
    }

    // ---------------------------------------------------------------- ordre

    public function test_le_nouvel_ordre_est_enregistre_et_la_premiere_photo_devient_principale(): void
    {
        $bien = $this->creerBien(self::AGENCE_A, ['statut' => 'disponible']);
        [$p1, $p2, $p3] = $this->creerMedias($bien, 'photo', 3);
        [$plan] = $this->creerMedias($bien, 'plan_2d', 1);

        $this->patchJson("/api/biens/{$bien->id}/medias/ordre", ['ids' => [$p3->id, $plan->id, $p1->id, $p2->id]], $this->entetesPour('agent', self::AGENCE_A))
            ->assertOk();

        $this->assertSame([0, 1, 2, 0], [$p3->fresh()->ordre, $p1->fresh()->ordre, $p2->fresh()->ordre, $plan->fresh()->ordre]);

        $this->getJson("/api/biens/{$bien->id}")
            ->assertOk()
            ->assertJsonPath('data.photo_principale.id', $p3->id)
            ->assertJsonPath('data.photos.*.id', [$p3->id, $p1->id, $p2->id])
            ->assertJsonPath('data.plans.0.id', $plan->id);
    }

    public function test_l_ordre_refuse_une_liste_incomplete_ou_un_media_d_un_autre_bien(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        [$p1, $p2] = $this->creerMedias($bien, 'photo', 2);
        [$etranger] = $this->creerMedias($this->creerBien(self::AGENCE_B), 'photo', 1);
        $agence = $this->entetesPour('agent', self::AGENCE_A);

        $this->patchJson("/api/biens/{$bien->id}/medias/ordre", ['ids' => [$p2->id]], $agence)
            ->assertUnprocessable()
            ->assertJsonPath('errors.ids.0', 'La liste doit contenir tous les médias de ce bien, une fois chacun.');

        $this->patchJson("/api/biens/{$bien->id}/medias/ordre", ['ids' => [$p2->id, $p1->id, $etranger->id]], $agence)
            ->assertUnprocessable();

        $this->patchJson("/api/biens/{$bien->id}/medias/ordre", ['ids' => [$p2->id, $p1->id]], $this->entetesPour('agent', self::AGENCE_B))
            ->assertForbidden();

        $this->assertSame([0, 1], [$p1->fresh()->ordre, $p2->fresh()->ordre]);
    }

    // ---------------------------------------------------------------- suppression

    public function test_la_suppression_efface_la_ligne_et_les_fichiers_et_resserre_l_ordre(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $this->envoyer($bien, UploadedFile::fake()->image('a.jpg'))->assertCreated();
        $this->envoyer($bien, UploadedFile::fake()->image('b.jpg'))->assertCreated();
        [$premiere, $seconde] = Media::orderBy('ordre')->get();
        $disque = Storage::disk(config('medias.disque'));

        $this->deleteJson("/api/biens/{$bien->id}/medias/{$premiere->id}", [], $this->entetesPour('agent', self::AGENCE_A))
            ->assertNoContent();

        $this->assertNull($premiere->fresh());
        $this->assertFalse($disque->exists($premiere->chemin));
        $this->assertFalse($disque->exists($premiere->cheminMiniature()));
        $this->assertSame(0, $seconde->fresh()->ordre, 'La photo restante devient la photo principale.');
        $this->assertTrue($disque->exists($seconde->chemin));
    }

    public function test_supprimer_un_media_d_un_autre_bien_renvoie_404_et_une_autre_agence_403(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $autreBien = $this->creerBien(self::AGENCE_A);
        [$media] = $this->creerMedias($autreBien, 'photo', 1);

        $this->deleteJson("/api/biens/{$bien->id}/medias/{$media->id}", [], $this->entetesPour('agent', self::AGENCE_A))
            ->assertNotFound();
        $this->deleteJson("/api/biens/{$autreBien->id}/medias/{$media->id}", [], $this->entetesPour('agent', self::AGENCE_B))
            ->assertForbidden();

        $this->assertNotNull($media->fresh());
    }

    public function test_supprimer_un_bien_efface_aussi_ses_fichiers(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $this->envoyer($bien, UploadedFile::fake()->image('photo.jpg'))->assertCreated();

        $this->deleteJson("/api/biens/{$bien->id}", [], $this->entetesPour('agent', self::AGENCE_A))->assertNoContent();

        $this->assertSame([], Storage::disk(config('medias.disque'))->allFiles());
    }

    // ---------------------------------------------------------------- lecture

    public function test_les_listes_et_la_carte_donnent_la_photo_principale(): void
    {
        $avecPhoto = $this->creerBien(self::AGENCE_A, ['statut' => 'disponible']);
        $sansPhoto = $this->creerBien(self::AGENCE_A, ['statut' => 'disponible']);
        [$principale] = $this->creerMedias($avecPhoto, 'photo', 2);

        $this->getJson('/api/biens/recherche')
            ->assertOk()
            ->assertJsonPath('data.0.id', $sansPhoto->id)
            ->assertJsonPath('data.0.photo_principale', null)
            ->assertJsonPath('data.1.photo_principale.miniature', $principale->urlMiniature());

        $this->getJson('/api/biens/carte')
            ->assertOk()
            ->assertJsonPath('data.1.miniature', $principale->urlMiniature());
    }

    public function test_les_fichiers_sont_servis_et_rien_d_autre(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $this->envoyer($bien, UploadedFile::fake()->image('photo.jpg'))->assertCreated();
        $media = Media::sole();

        $this->get($media->url())->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get($media->urlMiniature())->assertOk();

        $this->get('/api/biens/fichiers/biens/1/'.Str::uuid().'.jpg')->assertNotFound();
        $this->get('/api/biens/fichiers/../../.env')->assertNotFound();
        $this->get('/api/biens/fichiers/biens/1/autre.php')->assertNotFound();
    }

    // ---------------------------------------------------------------- outils

    private function envoyer(Bien $bien, UploadedFile $fichier, string $type = 'photo', ?array $entetes = null): TestResponse
    {
        return $this->post(
            "/api/biens/{$bien->id}/medias",
            ['type' => $type, 'fichier' => $fichier],
            ($entetes ?? $this->entetesPour('agent', self::AGENCE_A)) + ['Accept' => 'application/json'],
        );
    }

    /** Lignes en base sans fichier : suffit pour tester limites et ordre. @return list<Media> */
    private function creerMedias(Bien $bien, string $type, int $nombre): array
    {
        return collect(range(0, $nombre - 1))
            ->map(fn (int $ordre) => $bien->medias()->create([
                'type' => $type,
                'chemin' => "biens/{$bien->id}/".Str::uuid().'.jpg',
                'ordre' => $ordre,
            ]))
            ->all();
    }

    /** @return array{0: int, 1: int} largeur et hauteur du fichier enregistré */
    private function dimensions(string $chemin): array
    {
        $taille = getimagesizefromstring(Storage::disk(config('medias.disque'))->get($chemin));

        return [$taille[0], $taille[1]];
    }

    /**
     * Un vrai JPEG auquel on ajoute un bloc EXIF contenant une position GPS (33° 35' 12.34" N),
     * comme celui qu'écrit un téléphone. Structure : en-tête TIFF, IFD0 → IFD GPS → latitude.
     */
    private function jpegAvecPositionGps(): string
    {
        $image = imagecreatetruecolor(800, 600);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 120, 60));
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();

        $tiff = 'II'.pack('vV', 42, 8)                                   // little-endian, IFD0 à l'octet 8
            .pack('v', 1).pack('vvVV', 0x8825, 4, 1, 26).pack('V', 0)     // IFD0 : un seul champ, GPSInfo → octet 26
            .pack('v', 2)                                                // IFD GPS : deux champs
            .pack('vvV', 0x0001, 2, 2).'N'."\0\0\0"                      //   GPSLatitudeRef = "N"
            .pack('vvVV', 0x0002, 5, 3, 56).pack('V', 0)                 //   GPSLatitude → octet 56
            .pack('V*', 33, 1, 35, 1, 1234, 100);                        // 33/1, 35/1, 1234/100

        $exif = "Exif\0\0".$tiff;

        // Le bloc APP1 (0xFFE1) se place juste après le marqueur de début d'image (0xFFD8).
        return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
    }
}
