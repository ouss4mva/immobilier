<?php

namespace Tests\Feature;

use App\Models\Bien;
use App\Models\Media;
use Database\Seeders\PhotosDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreeDesBiens;
use Tests\TestCase;

/**
 * Rôle : vérifie l'import des photos de démonstration : couverture en premier, crédit, pas de doublon, limite.
 * Tickets Jira : IMMO-19, IMMO-23
 *
 * Le seeder lit ici un petit CSV et de vraies petites images créées pour le test (pas les 92 Mo de démo),
 * et écrit sur un faux disque (Storage::fake).
 */
class PhotosDemoSeederTest extends TestCase
{
    use CreeDesBiens;
    use RefreshDatabase;

    private const CREDIT = 'Houses Dataset, Ahmed et Moustafa, 2016 (demo uniquement)';

    private string $dossier;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('medias.disque'));
        $this->app['env'] = 'local'; // le seeder refuse de tourner hors du local

        // Deux villas : la photo de couverture de la première est en 2e ligne, pour vérifier qu'elle passe en tête.
        // Chaque image a sa propre largeur : on reconnaît ainsi la façade (300 px) une fois enregistrée.
        $this->dossier = sys_get_temp_dir().'/photos-demo-'.uniqid();
        File::makeDirectory("{$this->dossier}/images", 0755, true);
        foreach (['facade' => 300, 'chambre' => 200, 'cuisine' => 220] as $nom => $largeur) {
            imagejpeg(imagecreatetruecolor($largeur, 150), "{$this->dossier}/images/{$nom}.jpg");
        }
        File::put("{$this->dossier}/photos.csv", implode("\n", [
            'reference,ordre,type_photo,fichier,couverture,credit',
            'BIEN-0001,2,chambre,images/chambre.jpg,0,"'.self::CREDIT.'"',
            'BIEN-0001,1,facade,images/facade.jpg,1,"'.self::CREDIT.'"',
            'BIEN-0001,3,cuisine,images/cuisine.jpg,0,"'.self::CREDIT.'"',
            'BIEN-0002,1,chambre,images/chambre.jpg,1,"'.self::CREDIT.'"',
            'BIEN-9999,1,facade,images/facade.jpg,1,"'.self::CREDIT.'"',
        ])."\n");
        config(['medias.photos_demo_csv' => "{$this->dossier}/photos.csv", 'medias.photos_demo_limite' => null]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dossier);
        parent::tearDown();
    }

    public function test_les_photos_sont_ajoutees_avec_la_couverture_en_premier_et_leur_credit(): void
    {
        $villa = $this->bienDeDemo('BIEN-0001');

        $this->seed(PhotosDemoSeeder::class);

        $photos = $villa->medias()->orderBy('ordre')->get();
        $this->assertCount(3, $photos);
        $this->assertSame([0, 1, 2], $photos->pluck('ordre')->all());
        $this->assertSame(self::CREDIT, $photos[0]->credit);
        $this->assertSame(300, getimagesizefromstring(Storage::disk(config('medias.disque'))->get($photos[0]->chemin))[0], 'La façade (couverture) a l’ordre 0.');
        Storage::disk(config('medias.disque'))->assertExists([$photos[0]->chemin, $photos[0]->cheminMiniature()]);

        // La couverture est la photo principale de la fiche (ordre 0), avec son crédit.
        $this->getJson("/api/biens/{$villa->id}")
            ->assertOk()
            ->assertJsonCount(3, 'data.photos')
            ->assertJsonPath('data.photos.0.id', $photos[0]->id)
            ->assertJsonPath('data.photos.0.credit', self::CREDIT);
    }

    public function test_le_seeder_relance_deux_fois_ne_cree_aucun_doublon(): void
    {
        $this->bienDeDemo('BIEN-0001');
        $this->bienDeDemo('BIEN-0002');

        $this->seed(PhotosDemoSeeder::class);
        $this->seed(PhotosDemoSeeder::class);

        $this->assertSame(4, Media::count());
        $this->assertCount(8, Storage::disk(config('medias.disque'))->allFiles()); // 4 images + 4 miniatures
    }

    public function test_photos_limit_ne_charge_que_les_premiers_biens_du_csv(): void
    {
        $premier = $this->bienDeDemo('BIEN-0001');
        $second = $this->bienDeDemo('BIEN-0002');
        config(['medias.photos_demo_limite' => 1]);

        $this->seed(PhotosDemoSeeder::class);

        $this->assertSame(3, $premier->medias()->count());
        $this->assertSame(0, $second->medias()->count());
    }

    public function test_un_bien_sans_photo_est_gere_dans_la_fiche_la_liste_et_la_carte(): void
    {
        $this->bienDeDemo('BIEN-0001');
        $terrain = $this->bienDeDemo('BIEN-0003', ['type_bien' => 'terrain', 'transaction' => 'vente', 'prix' => 900000]);

        $this->seed(PhotosDemoSeeder::class);

        $this->getJson("/api/biens/{$terrain->id}")->assertOk()->assertJsonPath('data.photos', []);
        $this->getJson('/api/biens/recherche?transaction=vente')
            ->assertOk()
            ->assertJsonPath('data.0.id', $terrain->id)
            ->assertJsonPath('data.0.photo_principale', null);
        $carte = collect($this->getJson('/api/biens/carte')->assertOk()->json('data'))->keyBy('id');
        $this->assertNull($carte[$terrain->id]['miniature']);
        $this->assertNotNull($carte->first(fn ($point) => $point['id'] !== $terrain->id)['miniature']);
    }

    /** Un bien disponible portant la référence du CSV de démonstration. */
    private function bienDeDemo(string $reference, array $valeurs = []): Bien
    {
        $bien = $this->creerBien($valeurs + ['statut' => 'disponible', 'transaction' => 'location_longue']);
        $bien->reference = $reference;
        $bien->save();

        return $bien;
    }
}
