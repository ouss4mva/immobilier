<?php

namespace Database\Seeders;

use App\Models\Bien;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Rôle : importe les 1 800 biens de démonstration de database/data/biens_demo_maroc.csv dans biens_db.
 * Ticket Jira : IMMO-15
 *
 * Tous les biens appartiennent à l'agence de l'application (une seule agence) et sont disponibles.
 * Relancer le seeder n'ajoute que les références absentes : jamais de doublon.
 * Lancement : php artisan db:seed --class=BiensDemoMarocSeeder (ou migrate:fresh --seed)
 */
class BiensDemoMarocSeeder extends Seeder
{
    private const FICHIER = 'data/biens_demo_maroc.csv';

    private const TAILLE_PAQUET = 200;

    private const AGENCE_ID = 1;

    public function run(): void
    {
        // Jamais en production : ce sont des annonces de démonstration.
        if (! app()->environment('local')) {
            throw new RuntimeException("BiensDemoMarocSeeder ne tourne qu'en local.");
        }

        $fichier = fopen(database_path(self::FICHIER), 'r') ?: throw new RuntimeException('CSV introuvable : '.self::FICHIER);
        $entetes = $this->lireEntetes($fichier);
        $dejaPresentes = Bien::query()->whereNotNull('reference')->pluck('reference')->flip()->all();

        $paquet = [];
        $ajoutes = 0;
        $ignores = 0;
        $numero = 1; // ligne d'en-tête

        // fgetcsv lit une ligne du fichier CSV, même si une description contient des retours à la ligne.
        while (($cellules = fgetcsv($fichier, null, ',', '"', '')) !== false) {
            $numero++;
            if (count($cellules) !== count($entetes)) {
                throw new RuntimeException("biens_demo_maroc.csv, ligne {$numero} : ".count($cellules).' colonnes au lieu de '.count($entetes).'.');
            }

            $ligne = new LigneBienDemo(array_combine($entetes, $cellules), $numero);
            if (isset($dejaPresentes[$ligne->reference()])) {
                $ignores++;

                continue;
            }

            $dejaPresentes[$ligne->reference()] = true;
            $paquet[] = $ligne;
            if (count($paquet) === self::TAILLE_PAQUET) {
                $ajoutes += $this->inserer($paquet);
                $paquet = [];
            }
        }
        fclose($fichier);
        $ajoutes += $this->inserer($paquet);

        $this->command?->info("{$ajoutes} biens de démonstration ajoutés, {$ignores} déjà présents.");
    }

    /** Lit la ligne d'en-tête et vérifie qu'elle a les colonnes attendues, dans l'ordre. */
    private function lireEntetes($fichier): array
    {
        $entetes = fgetcsv($fichier, null, ',', '"', '') ?: [];
        $entetes[0] = preg_replace('/^\xEF\xBB\xBF/', '', $entetes[0] ?? ''); // marque BOM éventuelle

        if ($entetes !== LigneBienDemo::COLONNES) {
            throw new RuntimeException('En-têtes de biens_demo_maroc.csv inattendus : '.implode(',', $entetes));
        }

        return $entetes;
    }

    /**
     * Insère un paquet de biens avec leurs caractéristiques et leur localisation, en une transaction.
     *
     * @param  list<LigneBienDemo>  $lignes
     */
    private function inserer(array $lignes): int
    {
        if ($lignes === []) {
            return 0;
        }

        DB::transaction(function () use ($lignes) {
            $maintenant = now();
            DB::table('biens')->insert(array_map(fn (LigneBienDemo $ligne) => $ligne->bien() + [
                'agence_id' => self::AGENCE_ID,
                'statut' => 'disponible',
                'created_at' => $maintenant,
                'updated_at' => $maintenant,
            ], $lignes));

            // Les id viennent d'être attribués par MySQL : on les retrouve par la référence.
            $ids = DB::table('biens')
                ->whereIn('reference', array_map(fn (LigneBienDemo $ligne) => $ligne->reference(), $lignes))
                ->pluck('id', 'reference');

            DB::table('caracteristiques')->insert(array_map(
                fn (LigneBienDemo $ligne) => ['bien_id' => $ids[$ligne->reference()]] + $ligne->caracteristiques(),
                $lignes,
            ));
            DB::table('localisations')->insert(array_map(
                fn (LigneBienDemo $ligne) => ['bien_id' => $ids[$ligne->reference()]] + $ligne->localisation(),
                $lignes,
            ));
        });

        return count($lignes);
    }
}
