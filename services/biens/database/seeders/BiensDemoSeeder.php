<?php

namespace Database\Seeders;

use App\Models\Bien;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Rôle : crée des annonces de démonstration géolocalisées pour la carte et « autour de moi ».
 * Ticket Jira : IMMO-18
 *
 * Données fictives : position = centre approximatif d'un quartier + décalage aléatoire (1 km au plus).
 * Ne remplace pas l'import du vrai dataset (DatasetBiensSeeder, IMMO-15).
 * Lancement : php artisan db:seed --class=BiensDemoSeeder
 */
class BiensDemoSeeder extends Seeder
{
    private const NOMBRE = 120;

    private const DECALAGE_MAX_KM = 1.0;

    private const KM_PAR_DEGRE = 111.32;

    /** [ville, quartier, latitude, longitude] : centres approximatifs, à vérifier sur la carte. */
    private const QUARTIERS = [
        ['Casablanca', 'Maârif', 33.5870, -7.6330],
        ['Casablanca', 'Gauthier', 33.5925, -7.6290],
        ['Casablanca', 'Anfa', 33.5900, -7.6550],
        ['Casablanca', 'Aïn Diab', 33.5900, -7.6880],
        ['Casablanca', 'Bourgogne', 33.5990, -7.6390],
        ['Casablanca', 'Sidi Maârouf', 33.5300, -7.6470],
        ['Rabat', 'Agdal', 33.9960, -6.8500],
        ['Rabat', 'Hassan', 34.0200, -6.8300],
        ['Rabat', 'Hay Riad', 33.9580, -6.8700],
        ['Rabat', 'Souissi', 33.9800, -6.8250],
        ['Marrakech', 'Guéliz', 31.6370, -8.0100],
        ['Marrakech', 'Hivernage', 31.6230, -8.0170],
        ['Marrakech', 'Palmeraie', 31.6700, -7.9700],
        ['Tanger', 'Malabata', 35.7800, -5.7750],
        ['Tanger', 'Centre-ville', 35.7700, -5.8050],
        ['Agadir', 'Founty', 30.4000, -9.5900],
    ];

    public function run(): void
    {
        // Jamais en production : ces annonces sont fictives.
        if (! app()->environment('local')) {
            throw new RuntimeException("BiensDemoSeeder ne tourne qu'en local.");
        }

        // Ne mélange pas la démo avec des biens existants, et ne s'ajoute pas deux fois.
        if (Bien::query()->exists()) {
            $this->command?->warn('biens_db contient déjà des biens : aucune donnée de démonstration ajoutée.');

            return;
        }

        mt_srand(18); // mêmes données à chaque lancement

        DB::transaction(function () {
            for ($i = 0; $i < self::NOMBRE; $i++) {
                $this->creerBien(self::QUARTIERS[$i % count(self::QUARTIERS)]);
            }
        });

        $this->command?->info(self::NOMBRE.' biens de démonstration créés.');
    }

    private function creerBien(array $quartier): void
    {
        [$ville, $nomQuartier, $latitude, $longitude] = $quartier;
        $type = $this->auHasard(['appartement', 'appartement', 'studio', 'duplex', 'villa']);
        $transaction = $this->transaction();
        $chambres = match ($type) { 'studio' => 0, 'villa' => mt_rand(3, 6), default => mt_rand(1, 4) };
        [$lat, $lng] = $this->decaler($latitude, $longitude);

        $bien = new Bien([
            'titre' => ucfirst($type).($chambres > 0 ? " {$chambres} ch." : '')." — {$nomQuartier}",
            'type_bien' => $type,
            'transaction' => $transaction,
            'prix' => $this->prix($transaction),
            'statut' => $this->statut(),
        ]);
        $bien->agence_id = mt_rand(1, 3); // agences du service auth (pas de clé étrangère)
        $bien->save();

        $immeuble = $type !== 'villa';
        $bien->caracteristique()->create([
            'surface' => match ($type) { 'studio' => mt_rand(25, 45), 'villa' => mt_rand(200, 500), default => mt_rand(50, 160) },
            'nb_chambres' => $chambres,
            'nb_salles_bain' => max(1, intdiv($chambres, 2)),
            'etage' => $immeuble ? mt_rand(0, 10) : null,
            'ascenseur' => $immeuble && mt_rand(1, 100) <= 60,
            'parking' => mt_rand(1, 100) <= 50,
            'piscine' => mt_rand(1, 100) <= ($type === 'villa' ? 60 : 5),
        ]);
        $bien->localisation()->create([
            'ville' => $ville, 'quartier' => $nomQuartier, 'latitude' => $lat, 'longitude' => $lng,
        ]);
    }

    /** 60 % en location (un tiers courte, deux tiers longue), 40 % en vente. */
    private function transaction(): string
    {
        $tirage = mt_rand(1, 100);

        return match (true) { $tirage <= 20 => 'location_courte', $tirage <= 60 => 'location_longue', default => 'vente' };
    }

    private function prix(string $transaction): int
    {
        return match ($transaction) {
            'location_courte' => mt_rand(6, 50) * 50,     // 300 à 2 500 DH la nuit
            'location_longue' => mt_rand(30, 200) * 100,  // 3 000 à 20 000 DH par mois
            default => mt_rand(60, 400) * 10000,          // 600 000 à 4 000 000 DH
        };
    }

    /** 85 % disponibles ; le reste vérifie qu'un bien indisponible n'apparaît pas. */
    private function statut(): string
    {
        $tirage = mt_rand(1, 100);

        return match (true) { $tirage <= 85 => 'disponible', $tirage <= 92 => 'reserve', default => 'brouillon' };
    }

    /** Point tiré uniformément dans un disque de DECALAGE_MAX_KM autour du centre. */
    private function decaler(float $latitude, float $longitude): array
    {
        $distance = self::DECALAGE_MAX_KM * sqrt(mt_rand() / mt_getrandmax());
        $angle = 2 * M_PI * mt_rand() / mt_getrandmax();

        return [
            round($latitude + $distance * cos($angle) / self::KM_PAR_DEGRE, 7),
            round($longitude + $distance * sin($angle) / (self::KM_PAR_DEGRE * cos(deg2rad($latitude))), 7),
        ];
    }

    private function auHasard(array $valeurs): mixed
    {
        return $valeurs[mt_rand(0, count($valeurs) - 1)];
    }
}
