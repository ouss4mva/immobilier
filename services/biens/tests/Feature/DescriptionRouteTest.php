<?php

namespace Tests\Feature;

use App\Jobs\GenererDescriptionBien;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\CreeDesBiens;
use Tests\TestCase;

/**
 * Rôle : teste la route POST /api/biens/{id}/description/generer : réservée aux agents et admins, limitée
 * à 10 appels par minute, elle repasse la description en « à générer » et relance le job.
 * Tickets Jira : IMMO-23, IMMO-21
 */
class DescriptionRouteTest extends TestCase
{
    use CreeDesBiens;
    use RefreshDatabase;

    public function test_un_client_recoit_403_sur_la_route_de_generation(): void
    {
        $bien = $this->creerBien(['statut' => 'disponible']);

        $this->postJson("/api/biens/{$bien->id}/description/generer", [], $this->entetesPour('client'))->assertForbidden();
        $this->postJson("/api/biens/{$bien->id}/description/generer", [], $this->sansJeton())->assertUnauthorized();
        Queue::assertNothingPushed();
    }

    public function test_un_agent_relance_la_generation_et_le_job_part(): void
    {
        $bien = $this->creerBien(['description' => 'Ancien texte généré par le modèle.', 'mode_description' => 'auto',
            'statut_description' => 'redigee', 'generateur_description' => 'modele']);

        $this->postJson("/api/biens/{$bien->id}/description/generer", [], $this->entetesPour('agent', 1))
            ->assertAccepted()
            ->assertJsonPath('data.statut_description', 'a_generer');

        Queue::assertPushed(GenererDescriptionBien::class, fn ($job) => $job->bienId === $bien->id);
    }

    public function test_la_route_de_generation_est_limitee_a_10_appels_par_minute(): void
    {
        $bien = $this->creerBien(['mode_description' => 'auto', 'statut_description' => 'a_generer']);

        foreach (range(1, 10) as $appel) {
            $this->postJson("/api/biens/{$bien->id}/description/generer", [], $this->entetesPour('agent', 1))->assertAccepted();
        }

        $this->postJson("/api/biens/{$bien->id}/description/generer", [], $this->entetesPour('agent', 1))->assertTooManyRequests();
    }
}
