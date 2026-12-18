<?php

namespace Database\Seeders;

use App\Models\Bien;
use App\Services\Modele3dService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Rôle : rattache les modèles 3D de démonstration à des annonces, déjà publiés.
 * Ticket Jira : IMMO-20
 *
 * Les fichiers ne sont pas dans Git : on les dépose dans storage/app/demo-3d/ (voir docs/modeles-3d-demo.md),
 * avec un credits.json qui donne, pour chaque fichier, l'auteur, la licence, le lien et le type de vue :
 *   { "salon.glb": { "auteur": "Jane Doe", "licence": "CC-BY", "url": "https://sketchfab.com/…", "type": "interieur" } }
 * Chaque modèle va sur une annonce différente (les plus récentes, sans modèle 3D), et passe par Modele3dService.
 * Lancement : php artisan db:seed --class=Modele3dDemoSeeder
 */
class Modele3dDemoSeeder extends Seeder
{
    public function __construct(private readonly Modele3dService $modeles) {}

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException("Modele3dDemoSeeder ne tourne qu'en local.");
        }

        $dossier = storage_path('app/demo-3d');
        $fichiers = glob("{$dossier}/*.glb") ?: [];

        if ($fichiers === []) {
            $this->command?->info('Aucun fichier .glb dans storage/app/demo-3d : rien à faire (voir docs/modeles-3d-demo.md).');

            return;
        }

        $credits = $this->lireCredits("{$dossier}/credits.json");
        $biens = Bien::query()
            ->where('statut', 'disponible')
            ->whereDoesntHave('modeles3d')
            ->orderByDesc('id')
            ->limit(count($fichiers))
            ->get();

        $ajoutes = 0;
        foreach ($fichiers as $chemin) {
            $bien = $biens[$ajoutes] ?? null; // une annonce par modèle accepté
            $credit = $credits[basename($chemin)] ?? null;

            if ($bien && $this->peutEtreAjoute($chemin, $credit)) {
                $this->rattacher($bien, $chemin, $credit);
                $ajoutes++;
            }
        }

        $this->command?->info("{$ajoutes} modèle(s) 3D de démonstration publié(s).");
    }

    /** Lit credits.json (un objet : nom du fichier → crédit). Absent ou illisible : aucun crédit. */
    private function lireCredits(string $chemin): array
    {
        $credits = is_file($chemin) ? json_decode(file_get_contents($chemin), true) : null;

        if (! is_array($credits)) {
            $this->command?->warn('credits.json absent ou illisible : aucun modèle ne peut être crédité.');

            return [];
        }

        return $credits;
    }

    /** Vrai si le fichier est un vrai .glb et que son crédit est complet ; sinon, l'explique et renvoie faux. */
    private function peutEtreAjoute(string $chemin, ?array $credit): bool
    {
        $nom = basename($chemin);

        if (file_get_contents($chemin, false, null, 0, 4) !== 'glTF') {
            $this->command?->warn("{$nom} ignoré : ce n'est pas un fichier .glb valide.");

            return false;
        }

        if (empty($credit['auteur']) || ! in_array($credit['licence'] ?? null, config('modeles3d.licences'), true)) {
            $this->command?->warn("{$nom} ignoré : auteur ou licence (CC0, CC-BY, propre) manquant dans credits.json.");

            return false;
        }

        return true;
    }

    /** Ajoute le modèle au bien comme un envoi de l'agence, puis le publie. */
    private function rattacher(Bien $bien, string $chemin, array $credit): void
    {
        $type = ($credit['type'] ?? 'interieur') === 'exterieur' ? 'exterieur' : 'interieur';

        $modele = $this->modeles->ajouter($bien, $type, new UploadedFile($chemin, basename($chemin), null, null, true), [
            'credit_auteur' => $credit['auteur'],
            'credit_licence' => $credit['licence'],
            'credit_url' => $credit['url'] ?? null,
        ]);
        $this->modeles->publier($modele);

        $this->command?->info(basename($chemin)." → bien {$bien->id} ({$type}).");
    }
}
