<?php

namespace Tests\Feature;

use Database\Seeders\BiensDemoMarocSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Rôle : vérifie l'import des 1 800 biens de démonstration : pas de doublon au second passage, aucun agent responsable.
 * Tickets Jira : IMMO-15, IMMO-23
 */
class BiensDemoMarocSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_seeder_relance_deux_fois_ne_cree_pas_de_doublon_et_laisse_agent_id_vide(): void
    {
        // Le seeder refuse de tourner hors de l'environnement local.
        $this->app['env'] = 'local';

        $this->seed(BiensDemoMarocSeeder::class);
        $this->seed(BiensDemoMarocSeeder::class);

        $this->assertSame(1800, DB::table('biens')->count());
        $this->assertSame(1800, DB::table('biens')->distinct()->count('reference'));
        $this->assertSame(1800, DB::table('caracteristiques')->count());
        $this->assertSame(1800, DB::table('localisations')->count());
        $this->assertSame(0, DB::table('biens')->whereNotNull('agent_id')->count());
    }

    public function test_le_seeder_refuse_de_tourner_hors_du_local(): void
    {
        $this->expectExceptionMessage("BiensDemoMarocSeeder ne tourne qu'en local.");

        $this->seed(BiensDemoMarocSeeder::class);
    }
}
