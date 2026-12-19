<?php

namespace Database\Seeders;

use App\Models\Bien;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Rôle : ajoute à la galerie des biens de démonstration leurs photos, lues dans photos_biens_demo_maroc.csv.
 * Ticket Jira : IMMO-19
 *
 * Chaque photo passe par MediaService, comme un envoi de l'agence (ré-encodage, miniature, nom aléatoire).
 * La photo « couverture = 1 » est ajoutée en premier : elle a l'ordre 0, c'est la photo principale.
 * Relançable : un bien qui a déjà des photos est ignoré. PHOTOS_LIMIT (.env) limite le nombre de biens.
 * Les images sont dans database/seeders/data/photos/images/ (hors Git : voir le README.md de ce dossier).
 */
class PhotosDemoSeeder extends Seeder
{
    private const COLONNES = ['reference', 'ordre', 'type_photo', 'fichier', 'couverture', 'credit'];

    public function __construct(private readonly MediaService $medias) {}

    public function run(): void
    {
        // Jamais en production : ce sont des photos de démonstration.
        if (! app()->environment('local')) {
            throw new RuntimeException("PhotosDemoSeeder ne tourne qu'en local.");
        }

        $photosParBien = $this->lirePhotos(config('medias.photos_demo_csv'));
        $limite = config('medias.photos_demo_limite');
        if ($limite !== null) {
            $photosParBien = array_slice($photosParBien, 0, $limite, true);
        }

        $biens = Bien::query()->whereIn('reference', array_keys($photosParBien))->get()->keyBy('reference');
        $dejaIllustres = Media::query()->where('type', 'photo')->whereIn('bien_id', $biens->pluck('id'))
            ->distinct()->pluck('bien_id')->flip();

        $compte = ['biens' => 0, 'photos' => 0, 'ignores' => 0, 'inconnus' => 0];
        foreach ($photosParBien as $reference => $photos) {
            $bien = $biens[$reference] ?? null;
            if ($bien === null) {
                $compte['inconnus']++;

                continue;
            }
            if (isset($dejaIllustres[$bien->id])) {
                $compte['ignores']++;

                continue;
            }

            $this->ajouterPhotos($bien, $photos);
            $compte['biens']++;
            $compte['photos'] += count($photos);
            if ($compte['biens'] % 100 === 0) {
                $this->command?->info("… {$compte['biens']} biens illustrés");
            }
        }

        $this->command?->info("{$compte['photos']} photos ajoutées à {$compte['biens']} biens ; "
            ."{$compte['ignores']} biens déjà illustrés ignorés ; {$compte['inconnus']} références inconnues.");
    }

    /** Ajoute les photos du bien dans l'ordre reçu (couverture d'abord), avec leur crédit. */
    private function ajouterPhotos(Bien $bien, array $photos): void
    {
        foreach ($photos as $photo) {
            $fichier = new UploadedFile($photo['chemin'], basename($photo['chemin']), null, null, true);
            $this->medias->ajouter($bien, 'photo', $fichier, $photo['credit']);
        }
    }

    /**
     * Lit le CSV. Renvoie [référence => [photos]], dans l'ordre du fichier ; pour chaque bien,
     * la photo de couverture d'abord, puis les autres selon la colonne ordre.
     */
    private function lirePhotos(string $csv): array
    {
        $flux = is_file($csv) ? fopen($csv, 'r') : false;
        if ($flux === false) {
            throw new RuntimeException("CSV des photos introuvable : {$csv}");
        }

        $entetes = fgetcsv($flux, null, ',', '"', '');
        if ($entetes !== self::COLONNES) {
            throw new RuntimeException('photos_biens_demo_maroc.csv : colonnes attendues '.implode(', ', self::COLONNES).'.');
        }

        $photos = [];
        $numero = 1;
        while (($cellules = fgetcsv($flux, null, ',', '"', '')) !== false) {
            $numero++;
            $ligne = array_combine(self::COLONNES, $cellules);
            $photos[$ligne['reference']][] = $this->photo($ligne, dirname($csv), $numero);
        }
        fclose($flux);

        foreach ($photos as &$photosDuBien) {
            usort($photosDuBien, fn (array $a, array $b) => [$b['couverture'], $a['ordre']] <=> [$a['couverture'], $b['ordre']]);
        }

        return $photos;
    }

    /** Une ligne du CSV → chemin complet du fichier, crédit, couverture et ordre. */
    private function photo(array $ligne, string $dossier, int $numero): array
    {
        // Le fichier doit rester dans le dossier des photos : pas de « .. » dans son chemin.
        $chemin = $dossier.'/'.$ligne['fichier'];
        if (str_contains($ligne['fichier'], '..') || ! is_file($chemin)) {
            throw new RuntimeException("photos_biens_demo_maroc.csv, ligne {$numero} : fichier introuvable ({$ligne['fichier']}).");
        }

        return [
            'chemin' => $chemin,
            'credit' => $ligne['credit'] !== '' ? $ligne['credit'] : null,
            'couverture' => $ligne['couverture'] === '1',
            'ordre' => (int) $ligne['ordre'],
        ];
    }
}
