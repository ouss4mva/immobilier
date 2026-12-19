<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Rôle : données de démonstration lancées par « php artisan migrate:fresh --seed » (local seulement).
 * Ticket Jira : IMMO-15
 *
 * Ordre : les biens du CSV, puis des photos et un plan pour une dizaine d'entre eux (IMMO-19),
 * puis les modèles 3D de storage/app/demo-3d s'il y en a (IMMO-20).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BiensDemoMarocSeeder::class,
            MediasDemoSeeder::class,
            Modele3dDemoSeeder::class,
        ]);
    }
}
