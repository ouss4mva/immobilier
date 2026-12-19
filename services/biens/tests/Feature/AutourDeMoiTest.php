<?php

namespace Tests\Feature;

use App\Http\Controllers\RechercheBienController;
use App\Services\AutourDeMoiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreeDesBiens;
use Tests\TestCase;

/**
 * Rôle : teste « autour de moi » (rayon, tri, distance, biens exclus, paramètres) et la liste légère de la carte.
 * Tickets Jira : IMMO-18, IMMO-19, IMMO-23
 */
class AutourDeMoiTest extends TestCase
{
    use CreeDesBiens;
    use RefreshDatabase;

    /** Point de départ des recherches : centre de Casablanca. */
    private const LAT = 33.5731;

    private const LNG = -7.5898;

    private const RABAT = ['latitude' => 34.0209, 'longitude' => -6.8416];

    /** Kilomètres par degré sur la sphère de ST_Distance_Sphere (rayon par défaut : 6 370 986 m). */
    private const KM_PAR_DEGRE = 6370.986 * M_PI / 180;

    public function test_un_bien_a_3_km_est_renvoye_pour_un_rayon_de_5_km_et_pas_pour_2_km(): void
    {
        // Au nord et à l'est : vérifie l'écart en latitude et celui, plus large, en longitude.
        $nord = $this->locationA($this->auNord(3));
        $est = $this->locationA($this->aLEst(3));

        $reponse = $this->autourDeMoi(['rayon_km' => 5])->assertOk();
        $this->assertEqualsCanonicalizing([$nord, $est], $reponse->json('data.*.id'));
        foreach ($reponse->json('data.*.distance_km') as $distance) {
            $this->assertEqualsWithDelta(3.0, $distance, 0.05);
        }

        $this->autourDeMoi(['rayon_km' => 2])->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_les_resultats_vont_du_plus_proche_au_plus_loin_avec_la_distance(): void
    {
        $a4km = $this->locationA($this->auNord(4));
        $a1km = $this->locationA($this->aLEst(1));
        $a2km = $this->locationA($this->auNord(-2.5));

        $reponse = $this->autourDeMoi(['rayon_km' => 5])->assertOk();

        $this->assertSame([$a1km, $a2km, $a4km], $reponse->json('data.*.id'));
        $this->assertEqualsWithDelta([1.0, 2.5, 4.0], $reponse->json('data.*.distance_km'), 0.05);
    }

    public function test_le_rayon_vaut_5_km_par_defaut(): void
    {
        $dedans = $this->locationA($this->auNord(4.5));
        $this->locationA($this->auNord(5.5));

        $reponse = $this->autourDeMoi()->assertOk()->assertJsonPath('data.*.id', [$dedans]);

        // JSON ne distingue pas 5 et 5.0 : on compare la valeur, pas le type.
        $this->assertEquals(5, $reponse->json('rayon_km'));
    }

    public function test_un_bien_en_vente_n_est_jamais_renvoye(): void
    {
        $courte = $this->locationA($this->auNord(0.5), ['transaction' => 'location_courte']);
        $this->locationA($this->auNord(0.5), ['transaction' => 'vente']);

        $this->autourDeMoi(['rayon_km' => 50])->assertOk()->assertJsonPath('data.*.id', [$courte]);
    }

    public function test_un_bien_indisponible_n_est_jamais_renvoye(): void
    {
        foreach (['brouillon', 'reserve', 'loue'] as $statut) {
            $this->locationA($this->auNord(0.5), ['statut' => $statut]);
        }

        $this->autourDeMoi(['rayon_km' => 50])->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_des_parametres_invalides_sont_refuses_avec_un_message_en_francais(): void
    {
        $this->getJson('/api/biens/autour-de-moi')
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'lat' => 'La latitude (lat) est obligatoire.',
                'lng' => 'La longitude (lng) est obligatoire.',
            ]);

        $this->autourDeMoi(['lat' => 91, 'lng' => -181, 'rayon_km' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'lat' => 'La latitude (lat) doit être comprise entre -90 et 90.',
                'lng' => 'La longitude (lng) doit être comprise entre -180 et 180.',
                'rayon_km' => 'Le rayon (rayon_km) doit être compris entre 1 et 50 km.',
            ]);

        $this->autourDeMoi(['rayon_km' => 51])->assertUnprocessable()->assertJsonValidationErrors(['rayon_km']);

        $this->autourDeMoi(['lat' => 'nord'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lat' => 'La latitude (lat) doit être un nombre.']);
    }

    /** Latitude et longitude inversées donneraient 96,8 km au lieu de 85,2 entre les deux centres-villes. */
    public function test_la_distance_casablanca_rabat_est_d_environ_87_km(): void
    {
        $rabat = $this->creerBien(10, ['statut' => 'disponible'], [], self::RABAT + ['ville' => 'Rabat'])->id;

        // L'API plafonne le rayon à 50 km : le service, lui, accepte 100 km pour mesurer la distance.
        $trouve = app(AutourDeMoiService::class)->rechercher(self::LAT, self::LNG, 100)->get();

        $this->assertSame([$rabat], $trouve->pluck('id')->all());
        $this->assertEqualsWithDelta(86, (float) $trouve->first()->distance_km, 2);

        // Depuis Rabat même, l'API le trouve à quelques mètres ; depuis Casablanca, il est hors des 50 km.
        $this->autourDeMoi(['lat' => self::RABAT['latitude'], 'lng' => self::RABAT['longitude'], 'rayon_km' => 1])
            ->assertJsonPath('data.*.id', [$rabat]);
        $this->autourDeMoi(['rayon_km' => 50])->assertJsonCount(0, 'data');
    }

    public function test_la_pagination_garde_la_position_et_le_rayon(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            $this->locationA($this->auNord($i / 10));
        }

        $reponse = $this->autourDeMoi(['rayon_km' => 5])
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.total', 25);

        $suivante = $reponse->json('links.next');
        $this->assertStringContainsString('lat='.self::LAT, $suivante);
        $this->assertStringContainsString('rayon_km=5', $suivante);
    }

    // ---------------------------------------------------------------- carte

    public function test_la_carte_renvoie_une_liste_legere_des_biens_disponibles(): void
    {
        $disponible = $this->locationA($this->auNord(1), ['titre' => 'Studio Gauthier', 'prix' => 4200]);
        $this->locationA($this->auNord(1), ['statut' => 'brouillon']);

        $this->getJson('/api/biens/carte')
            ->assertOk()
            ->assertExactJson([
                'data' => [[
                    'id' => $disponible,
                    'titre' => 'Studio Gauthier',
                    'prix' => '4200.00',
                    'latitude' => round(self::LAT + 1 / self::KM_PAR_DEGRE, 7),
                    'longitude' => self::LNG,
                    'miniature' => null, // pas de photo (IMMO-19 : miniature de la photo principale)
                ]],
                'meta' => ['affiches' => 1, 'max' => 500, 'tronque' => false],
            ]);
    }

    public function test_la_carte_applique_les_memes_filtres_que_la_recherche(): void
    {
        $location = $this->locationA($this->auNord(1), ['prix' => 6000]);
        $vente = $this->locationA($this->auNord(1), ['transaction' => 'vente', 'prix' => 1500000]);
        $rabat = $this->creerBien(10, ['statut' => 'disponible'], [], self::RABAT + ['ville' => 'Rabat'])->id;

        $this->assertEqualsCanonicalizing([$vente], $this->idsCarte(['transaction' => 'vente']));
        $this->assertEqualsCanonicalizing([$rabat], $this->idsCarte(['ville' => 'Rabat']));
        $this->assertEqualsCanonicalizing([$location, $rabat], $this->idsCarte(['transaction' => 'location_longue', 'prix_max' => 8000]));

        $this->getJson('/api/biens/carte?transaction=location_longue&prix_min=-1')->assertUnprocessable()->assertJsonValidationErrors(['prix_min']);
        // IMMO-15 : pas de prix sans une transaction qui en fixe l'unité.
        $this->getJson('/api/biens/carte?prix_max=8000')->assertUnprocessable()->assertJsonValidationErrors(['prix_max']);
    }

    public function test_la_carte_est_limitee_a_500_points(): void
    {
        $max = RechercheBienController::POINTS_CARTE_MAX;
        $this->insererBiensEnMasse($max + 1);

        $reponse = $this->getJson('/api/biens/carte')->assertOk()->assertJsonCount($max, 'data');

        $this->assertSame(['affiches' => $max, 'max' => $max, 'tronque' => true], $reponse->json('meta'));
    }

    // ---------------------------------------------------------------- outils

    /** Crée un bien en location longue, disponible, à cette position ; renvoie son id. */
    private function locationA(array $position, array $bien = []): int
    {
        return $this->creerBien(10, $bien + ['transaction' => 'location_longue', 'statut' => 'disponible'], [], $position)->id;
    }

    private function auNord(float $km): array
    {
        return ['latitude' => round(self::LAT + $km / self::KM_PAR_DEGRE, 7), 'longitude' => self::LNG];
    }

    private function aLEst(float $km): array
    {
        return ['latitude' => self::LAT, 'longitude' => round(self::LNG + $km / (self::KM_PAR_DEGRE * cos(deg2rad(self::LAT))), 7)];
    }

    private function autourDeMoi(array $parametres = []): TestResponse
    {
        return $this->getJson('/api/biens/autour-de-moi?'.http_build_query($parametres + ['lat' => self::LAT, 'lng' => self::LNG]));
    }

    private function idsCarte(array $filtres): array
    {
        return $this->getJson('/api/biens/carte?'.http_build_query($filtres))->assertOk()->json('data.*.id');
    }

    /** Insertion directe, sans modèles : 501 biens en quelques requêtes. */
    private function insererBiensEnMasse(int $nombre): void
    {
        $maintenant = now();
        DB::table('biens')->insert(array_map(fn (int $i) => [
            'agence_id' => 10, 'titre' => "Bien {$i}", 'type_bien' => 'appartement', 'transaction' => 'location_longue',
            'prix' => 5000, 'statut' => 'disponible', 'created_at' => $maintenant, 'updated_at' => $maintenant,
        ], range(1, $nombre)));

        DB::table('localisations')->insert(DB::table('biens')->pluck('id')->map(fn (int $id) => [
            'bien_id' => $id, 'ville' => 'Casablanca', 'latitude' => self::LAT, 'longitude' => self::LNG,
        ])->all());
    }
}
