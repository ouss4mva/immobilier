<?php

namespace Tests\Feature;

use App\Jobs\GenererDescriptionBien;
use App\Services\Description\DescriptionGenerator;
use App\Services\Description\GenerateurModele;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\CreeDesBiens;
use Tests\Concerns\SimuleGemini;
use Tests\TestCase;

/**
 * Rôle : teste les erreurs de Gemini : 429 (le job revient plus tard, puis repli), 500 et délai dépassé
 * (nouvel essai, puis repli au dernier), refus (repli tout de suite), et le log qui ne contient jamais la clé.
 * Tickets Jira : IMMO-23, IMMO-21
 */
class DescriptionErreursTest extends TestCase
{
    use CreeDesBiens;
    use RefreshDatabase;
    use SimuleGemini;

    public function test_le_job_fait_3_essais_avec_une_attente_croissante(): void
    {
        $job = new GenererDescriptionBien(1);

        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 30], $job->backoff());
    }

    public function test_une_erreur_429_relache_le_job_selon_retry_after_tant_qu_il_reste_des_essais(): void
    {
        $this->geminiEnErreur(429, ['Retry-After' => '12']);
        $bien = $this->bienAGenerer();

        $job = $this->lancer($bien->id, essai: 1);

        $job->assertReleased(delay: 12);
        $this->assertSame('a_generer', $bien->fresh()->statut_description);
    }

    public function test_une_erreur_429_persistante_passe_au_modele_de_phrases(): void
    {
        $this->geminiEnErreur(429, ['Retry-After' => '12']);
        $bien = $this->bienAGenerer();

        $job = $this->lancer($bien->id, essai: 3);

        $job->assertNotReleased();
        $this->assertRepliSurLeModele($bien);
    }

    public function test_une_erreur_500_est_reessayee_puis_remplacee_par_le_modele_au_dernier_essai(): void
    {
        $this->geminiEnErreur(500);
        $bien = $this->bienAGenerer();

        try {
            $this->lancer($bien->id, essai: 1);
            $this->fail('Une erreur 500 doit relancer le job.');
        } catch (RequestException) {
            $this->assertSame('a_generer', $bien->fresh()->statut_description);
        }

        $this->lancer($bien->id, essai: 3);
        $this->assertRepliSurLeModele($bien);
    }

    public function test_un_delai_depasse_passe_au_modele_de_phrases(): void
    {
        $this->avecGemini();
        Http::fake(fn () => throw new ConnectionException('Délai dépassé (cURL error 28).'));
        $this->executerLesJobsDeDescription();
        $bien = $this->bienAGenerer();

        // File synchrone : l'exception remonte, puis Laravel appelle failed(), qui utilise le modèle de phrases.
        try {
            GenererDescriptionBien::dispatch($bien->id);
        } catch (ConnectionException) {
        }

        $this->assertRepliSurLeModele($bien);
    }

    public function test_un_refus_passe_au_modele_et_le_log_donne_le_code_sans_la_cle(): void
    {
        $this->geminiEnErreur(403);
        $this->executerLesJobsDeDescription();
        $bien = $this->bienAGenerer();

        Log::shouldReceive('warning')->once()->withArgs(fn (string $message) => str_contains($message, "bien {$bien->id}")
            && str_contains($message, 'erreur 403')
            && ! str_contains($message, self::CLE_DE_TEST));

        GenererDescriptionBien::dispatch($bien->id);

        Http::assertSentCount(1);
        $this->assertRepliSurLeModele($bien);
    }

    /** Exécute le job comme si c'était son n-ième essai dans la file. */
    private function lancer(int $bienId, int $essai): GenererDescriptionBien
    {
        $job = (new GenererDescriptionBien($bienId))->withFakeQueueInteractions();
        $job->job->attempts = $essai;
        $job->handle(app(DescriptionGenerator::class), app(GenerateurModele::class));

        return $job;
    }

    private function bienAGenerer()
    {
        return $this->creerBien(['mode_description' => 'auto', 'statut_description' => 'a_generer']);
    }

    private function assertRepliSurLeModele($bien): void
    {
        $bien->refresh();
        $this->assertSame(['redigee', 'modele'], [$bien->statut_description, $bien->generateur_description]);
        $this->assertNotEmpty($bien->description);
    }
}
