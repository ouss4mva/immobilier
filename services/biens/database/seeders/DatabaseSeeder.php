<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Rôle : données de démonstration lancées par « php artisan migrate:fresh --seed » (local seulement).
 * Tickets Jira : IMMO-15, IMMO-19
 *
 * Ordre : les biens du CSV, puis leurs photos (IMMO-19, PHOTOS_LIMIT pour n'en charger qu'une partie),
 * puis les modèles 3D de storage/app/demo-3d s'il y en a (IMMO-20).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BiensDemoMarocSeeder::class,
            PhotosDemoSeeder::class,
            Modele3dDemoSeeder::class,
        ]);
    }
}
