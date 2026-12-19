<?php

namespace App\Console\Commands;

use App\Jobs\GenererDescriptionBien;
use App\Models\Bien;
use Illuminate\Console\Command;
use Throwable;

/**
 * Rôle : rédige les descriptions automatiques en attente (statut a_generer), pour remplir la démonstration.
 * Ticket Jira : IMMO-21
 *
 * Exemple : php artisan biens:generer-descriptions --limit=20
 * Les biens sont traités ici même, l'un après l'autre (pas besoin de queue:work). Avec Gemini, au plus un
 * appel par seconde (limite du job) ; si Gemini échoue, le modèle de phrases rédige le texte.
 */
class GenererDescriptions extends Command
{
    protected $signature = 'biens:generer-descriptions {--limit=20 : nombre maximal de biens à traiter}';

    protected $description = 'Rédige les descriptions automatiques des biens en attente (a_generer)';

    public function handle(): int
    {
        $ids = Bien::query()
            ->where('mode_description', 'auto')
            ->where('statut_description', 'a_generer')
            ->orderBy('id')
            ->limit(max(1, (int) $this->option('limit')))
            ->pluck('id');

        if ($ids->isEmpty()) {
            $this->info('Aucune description en attente.');

            return self::SUCCESS;
        }

        foreach ($ids as $id) {
            $this->genererUne($id);
            $bien = Bien::find($id, ['statut_description', 'generateur_description']);
            $this->line("Bien {$id} : {$bien->statut_description}".($bien->generateur_description ? " ({$bien->generateur_description})" : ''));
        }

        $this->afficherLeBilan($ids->all());

        return self::SUCCESS;
    }

    /** Rédige la description d'un bien ; une erreur inattendue n'arrête pas la commande. */
    private function genererUne(int $id): void
    {
        try {
            GenererDescriptionBien::dispatchSync($id);
        } catch (Throwable $erreur) {
            $this->warn("Bien {$id} : erreur inattendue (".class_basename($erreur).').');
        }
    }

    /** « N biens traités : X par Gemini, Y par le modèle de phrases, Z encore en attente. » */
    private function afficherLeBilan(array $ids): void
    {
        $biens = Bien::whereIn('id', $ids)->get(['statut_description', 'generateur_description']);

        $this->info(sprintf(
            '%d biens traités : %d par Gemini, %d par le modèle de phrases, %d encore en attente.',
            count($ids),
            $biens->where('generateur_description', 'gemini')->count(),
            $biens->where('generateur_description', 'modele')->count(),
            $biens->where('statut_description', 'a_generer')->count(),
        ));
    }
}
