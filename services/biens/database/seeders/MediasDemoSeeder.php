<?php

namespace Database\Seeders;

use App\Models\Bien;
use App\Services\MediaService;
use GdImage;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Rôle : ajoute des photos et un plan 2D de démonstration à une dizaine d'annonces.
 * Ticket Jira : IMMO-19
 *
 * Les images sont DESSINÉES par ce code (une maison sur un fond de couleur, un plan de pièces) :
 * aucune photo téléchargée sur internet. Elles passent par MediaService, comme un vrai envoi.
 * Lancement, après BiensDemoMarocSeeder (IMMO-15) : php artisan db:seed --class=MediasDemoSeeder (lancé aussi par DatabaseSeeder)
 */
class MediasDemoSeeder extends Seeder
{
    private const NOMBRE_DE_BIENS = 10;

    private const PHOTOS_PAR_BIEN = 3;

    /** Couleurs de fond [rouge, vert, bleu] : une par photo, pour distinguer les images dans la galerie. */
    private const FONDS = [[214, 168, 112], [126, 166, 199], [150, 184, 140], [205, 140, 120], [188, 170, 210]];

    public function __construct(private readonly MediaService $medias) {}

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException("MediasDemoSeeder ne tourne qu'en local.");
        }

        // Les biens disponibles les plus récents (en tête de liste) sans aucun média : relancer ne crée pas de doublons.
        $biens = Bien::query()
            ->where('statut', 'disponible')
            ->whereDoesntHave('medias')
            ->orderByDesc('id')
            ->limit(self::NOMBRE_DE_BIENS)
            ->get();

        foreach ($biens as $bien) {
            for ($numero = 1; $numero <= self::PHOTOS_PAR_BIEN; $numero++) {
                $couleur = self::FONDS[($bien->id + $numero) % count(self::FONDS)];
                $this->envoyer($bien, 'photo', $this->dessinerPhoto($couleur, "Bien {$bien->id} - photo {$numero}"), 'jpg');
            }
            $this->envoyer($bien, 'plan_2d', $this->dessinerPlan("Bien {$bien->id} - plan"), 'png');
        }

        $this->command?->info("Médias de démonstration ajoutés à {$biens->count()} bien(s).");
    }

    /** Enregistre l'image dans un fichier temporaire et la confie à MediaService (mêmes règles qu'un envoi). */
    private function envoyer(Bien $bien, string $type, GdImage $image, string $extension): void
    {
        $chemin = sys_get_temp_dir().'/demo-'.Str::uuid().'.'.$extension;
        $extension === 'png' ? imagepng($image, $chemin) : imagejpeg($image, $chemin, 90);

        $this->medias->ajouter($bien, $type, new UploadedFile($chemin, "demo.{$extension}", null, null, true));

        unlink($chemin);
    }

    /** Une maison simple (murs, toit, porte, fenêtres) devant un fond de couleur, avec une légende. */
    private function dessinerPhoto(array $fond, string $legende): GdImage
    {
        $image = imagecreatetruecolor(1600, 1067);
        $couleur = fn (int $r, int $v, int $b) => imagecolorallocate($image, $r, $v, $b);

        imagefilledrectangle($image, 0, 0, 1600, 760, $couleur(...$fond));                    // ciel
        imagefilledrectangle($image, 0, 760, 1600, 1067, $couleur(120, 150, 90));               // jardin
        imagefilledrectangle($image, 500, 430, 1100, 820, $couleur(245, 238, 225));             // murs
        imagefilledpolygon($image, [460, 440, 800, 200, 1140, 440], $couleur(170, 80, 60));     // toit
        imagefilledrectangle($image, 740, 620, 860, 820, $couleur(110, 70, 40));                // porte
        imagefilledrectangle($image, 560, 500, 690, 600, $couleur(150, 190, 220));              // fenêtre gauche
        imagefilledrectangle($image, 910, 500, 1040, 600, $couleur(150, 190, 220));             // fenêtre droite
        imagestring($image, 5, 40, 1020, $legende.' (image de demonstration)', $couleur(255, 255, 255));

        return $image;
    }

    /** Un plan vu de dessus : quatre pièces avec leur nom, traits noirs sur fond blanc. */
    private function dessinerPlan(string $legende): GdImage
    {
        $image = imagecreatetruecolor(1200, 800);
        $blanc = imagecolorallocate($image, 255, 255, 255);
        $noir = imagecolorallocate($image, 30, 30, 30);
        imagefill($image, 0, 0, $blanc);
        imagesetthickness($image, 6);

        $pieces = [
            'Salon' => [60, 60, 700, 460],
            'Cuisine' => [700, 60, 1140, 460],
            'Chambre' => [60, 460, 600, 740],
            'Salle de bain' => [600, 460, 1140, 740],
        ];
        foreach ($pieces as $nom => [$x1, $y1, $x2, $y2]) {
            imagerectangle($image, $x1, $y1, $x2, $y2, $noir);
            imagestring($image, 5, $x1 + 20, $y1 + 20, $nom, $noir);
        }
        imagestring($image, 3, 60, 760, $legende.' (plan de demonstration)', $noir);

        return $image;
    }
}
