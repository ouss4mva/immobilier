<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Rôle : vérifie que biens_db refuse elle-même les données invalides (contraintes du cahier des charges, section 4).
 * Tickets Jira : IMMO-15, IMMO-23, IMMO-20 (crédit des modèles 3D)
 */
class BaseBiensTest extends TestCase
{
    use RefreshDatabase;

    // Casablanca centre, Maârif (~4 km) et Rabat (~87 km).
    private const CASABLANCA = ['latitude' => 33.5731, 'longitude' => -7.5898];

    private const MAARIF = ['latitude' => 33.5850, 'longitude' => -7.6320];

    private const RABAT = ['latitude' => 34.0209, 'longitude' => -6.8416];

    /** Crédit obligatoire d'un modèle 3D depuis IMMO-20. */
    private const CREDIT = ['credit_auteur' => 'Agence test', 'credit_licence' => 'propre'];

    public function test_les_tests_tournent_sur_la_base_de_test_et_jamais_sur_biens_db(): void
    {
        $this->assertSame('biens_test', DB::connection()->getDatabaseName());
    }

    public function test_un_prix_nul_est_refuse(): void
    {
        $this->expectException(QueryException::class);
        $this->creerBien(['prix' => 0]);
    }

    public function test_un_titre_vide_est_refuse(): void
    {
        $this->expectException(QueryException::class);
        $this->creerBien(['titre' => '   ']);
    }

    public function test_un_statut_inconnu_est_refuse(): void
    {
        $this->expectException(QueryException::class);
        $this->creerBien(['statut' => 'archive']);
    }

    public function test_un_bien_cree_sans_statut_est_un_brouillon(): void
    {
        $id = $this->creerBien();

        $this->assertSame('brouillon', DB::table('biens')->where('id', $id)->value('statut'));
    }

    public function test_une_surface_nulle_est_refusee(): void
    {
        $id = $this->creerBien();

        $this->expectException(QueryException::class);
        $this->creerCaracteristiques($id, ['surface' => 0]);
    }

    public function test_un_bien_a_une_seule_ligne_de_caracteristiques(): void
    {
        $id = $this->creerBien();
        $this->creerCaracteristiques($id);

        $this->expectException(QueryException::class);
        $this->creerCaracteristiques($id);
    }

    public function test_des_caracteristiques_sans_bien_sont_refusees(): void
    {
        $this->expectException(QueryException::class);
        $this->creerCaracteristiques(999999);
    }

    public function test_une_latitude_hors_limites_est_refusee(): void
    {
        $id = $this->creerBien();

        $this->expectException(QueryException::class);
        $this->creerLocalisation($id, ['latitude' => 95, 'longitude' => -7.6]);
    }

    public function test_la_position_est_calculee_depuis_latitude_et_longitude(): void
    {
        $id = $this->creerBien();
        $this->creerLocalisation($id, self::MAARIF);

        $position = DB::selectOne(
            'SELECT ST_Latitude(position) AS latitude, ST_Longitude(position) AS longitude, ST_SRID(position) AS srid
             FROM localisations WHERE bien_id = ?',
            [$id],
        );

        $this->assertEqualsWithDelta(self::MAARIF['latitude'], $position->latitude, 0.000001);
        $this->assertEqualsWithDelta(self::MAARIF['longitude'], $position->longitude, 0.000001);
        $this->assertSame(4326, (int) $position->srid);
    }

    public function test_la_recherche_a_5_km_ne_renvoie_que_les_biens_proches(): void
    {
        $proche = $this->creerBien(['titre' => 'Appartement Maârif']);
        $this->creerLocalisation($proche, self::MAARIF);
        $loin = $this->creerBien(['titre' => 'Appartement Agdal']);
        $this->creerLocalisation($loin, self::RABAT + ['ville' => 'Rabat']);

        $ids = DB::table('localisations')
            ->whereRaw(
                'ST_Distance_Sphere(position, ST_SRID(POINT(?, ?), 4326)) <= ?',
                [self::CASABLANCA['longitude'], self::CASABLANCA['latitude'], 5000],
            )
            ->pluck('bien_id')
            ->all();

        $this->assertSame([$proche], $ids);
    }

    public function test_un_type_de_media_inconnu_est_refuse(): void
    {
        $id = $this->creerBien();

        $this->expectException(QueryException::class);
        DB::table('medias')->insert(['bien_id' => $id, 'type' => 'video', 'chemin' => 'biens/1/video.mp4']);
    }

    public function test_un_modele_3d_publie_sans_fichier_est_refuse(): void
    {
        $id = $this->creerBien();

        $this->expectException(QueryException::class);
        DB::table('modeles_3d')->insert(['bien_id' => $id, 'type' => 'interieur', 'statut' => 'publie', 'fichier_glb' => null] + self::CREDIT);
    }

    public function test_un_modele_3d_en_traitement_peut_ne_pas_avoir_de_fichier(): void
    {
        $id = $this->creerBien();
        DB::table('modeles_3d')->insert(['bien_id' => $id, 'type' => 'interieur'] + self::CREDIT);

        $this->assertSame('en_traitement', DB::table('modeles_3d')->where('bien_id', $id)->value('statut'));
    }

    public function test_supprimer_un_bien_supprime_ses_caracteristiques_localisation_medias_et_modeles_3d(): void
    {
        $id = $this->creerBien();
        $this->creerCaracteristiques($id);
        $this->creerLocalisation($id, self::MAARIF);
        DB::table('medias')->insert(['bien_id' => $id, 'type' => 'photo', 'chemin' => "biens/{$id}/salon.jpg"]);
        DB::table('modeles_3d')->insert(['bien_id' => $id, 'type' => 'exterieur'] + self::CREDIT);

        DB::table('biens')->where('id', $id)->delete();

        foreach (['caracteristiques', 'localisations', 'medias', 'modeles_3d'] as $table) {
            $this->assertSame(0, DB::table($table)->where('bien_id', $id)->count(), $table);
        }
    }

    private function creerBien(array $valeurs = []): int
    {
        return DB::table('biens')->insertGetId($valeurs + [
            'agence_id' => 1,
            'titre' => 'Appartement 3 pièces',
            'type_bien' => 'appartement',
            'transaction' => 'location_longue',
            'prix' => 6500,
        ]);
    }

    private function creerCaracteristiques(int $bienId, array $valeurs = []): void
    {
        DB::table('caracteristiques')->insert($valeurs + [
            'bien_id' => $bienId,
            'surface' => 85,
            'nb_chambres' => 2,
            'nb_salles_bain' => 1,
        ]);
    }

    private function creerLocalisation(int $bienId, array $valeurs): void
    {
        DB::table('localisations')->insert($valeurs + [
            'bien_id' => $bienId,
            'ville' => 'Casablanca',
        ]);
    }
}
