<?php

namespace Tests\Feature;

use App\Models\Modele3d;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreeDesBiens;
use Tests\Concerns\EnvoieDesModeles3d;
use Tests\TestCase;

/**
 * Rôle : teste l'envoi d'un modèle 3D (.glb) : fichier, poids, crédit, droits, fichier servi.
 * Tickets Jira : IMMO-23, IMMO-20
 *
 * Publication, liste et suppression : Modele3dPublicationTest. Photo 360° : Photo360Test.
 */
class Modele3dTest extends TestCase
{
    use CreeDesBiens;
    use EnvoieDesModeles3d;
    use RefreshDatabase;

    private const AGENCE_A = 10;

    private const AGENCE_B = 20;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('modeles3d.disque'));
    }

    public function test_un_fichier_glb_valide_est_accepte_et_attend_sa_publication(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $this->envoyerModele($bien, $this->fichierGlb())
            ->assertCreated()
            ->assertJsonPath('data.type', 'interieur')
            ->assertJsonPath('data.statut', 'a_valider')
            ->assertJsonPath('data.credit.auteur', 'Studio Atlas')
            ->assertJsonPath('data.credit.licence', 'CC-BY')
            ->assertJsonPath('data.credit.url', 'https://sketchfab.com/3d-models/maison');

        $modele = Modele3d::sole();
        $this->assertMatchesRegularExpression("#^biens/{$bien->id}/[0-9a-f-]{36}\.glb$#", $modele->fichier_glb);
        $this->assertStringNotContainsString('client', $modele->fichier_glb, 'Le nom d’origine ne doit jamais être gardé.');
        Storage::disk(config('modeles3d.disque'))->assertExists($modele->fichier_glb);
    }

    public function test_un_faux_glb_est_refuse(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $script = UploadedFile::fake()->createWithContent('modele.glb', '<?php system($_GET["c"]); ?>');

        $this->envoyerModele($bien, $script)
            ->assertUnprocessable()
            ->assertJsonPath('errors.fichier.0', 'Ce fichier n’est pas un modèle 3D .glb valide.');

        $this->assertSame(0, Modele3d::count());
    }

    public function test_un_fichier_de_plus_de_30_mo_est_refuse(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $this->envoyerModele($bien, UploadedFile::fake()->create('lourd.glb', 30 * 1024 + 1))
            ->assertUnprocessable()
            ->assertJsonPath('errors.fichier.0', 'Le fichier dépasse 30 Mo.');
    }

    public function test_un_modele_sans_credit_d_auteur_est_refuse(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $this->envoyerModele($bien, $this->fichierGlb(), ['credit_auteur' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('errors.credit_auteur.0', 'Indiquez l’auteur du modèle.');

        $this->assertSame(0, Modele3d::count());
    }

    public function test_une_licence_nc_ou_nd_est_refusee(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        foreach (['CC-BY-NC', 'CC-BY-ND'] as $licence) {
            $this->envoyerModele($bien, $this->fichierGlb(), ['credit_licence' => $licence])
                ->assertUnprocessable()
                ->assertJsonPath('errors.credit_licence.0', 'Licence acceptée : CC0, CC-BY ou « propre ».');
        }
    }

    public function test_un_lien_de_credit_qui_n_est_pas_une_adresse_web_est_refuse(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $this->envoyerModele($bien, $this->fichierGlb(), ['credit_url' => 'javascript:alert(1)'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('credit_url');
    }

    public function test_une_agence_etrangere_ne_peut_pas_envoyer_de_modele_403(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $this->envoyerModele($bien, $this->fichierGlb(), entetes: $this->entetesPour('agent', self::AGENCE_B))
            ->assertForbidden();

        $this->assertSame(0, Modele3d::count());
        $this->assertSame([], Storage::disk(config('modeles3d.disque'))->allFiles());
    }

    public function test_sans_jeton_l_envoi_renvoie_401(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $this->envoyerModele($bien, $this->fichierGlb(), entetes: $this->sansJeton())->assertUnauthorized();
    }

    public function test_le_fichier_glb_est_servi_avec_le_type_model_gltf_binary(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $url = $this->envoyerModele($bien, $this->fichierGlb())->json('data.url');

        $this->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'model/gltf-binary')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
