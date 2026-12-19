<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreeDesBiens;
use Tests\TestCase;

/**
 * Rôle : vérifie qui devient l'agent responsable (agent_id) d'un bien créé par l'agence.
 * Tickets Jira : IMMO-15 (une seule agence), IMMO-23
 *
 * Règle : l'agent connecté est responsable du bien ; seul l'admin d'agence peut en choisir un autre.
 */
class AgentResponsableTest extends TestCase
{
    use CreeDesBiens;
    use RefreshDatabase;

    private const AGENCE = 1;

    public function test_un_agent_devient_responsable_du_bien_qu_il_cree(): void
    {
        $this->creer(['agent_id' => 999], $this->entetesPour('agent', self::AGENCE, id: 7))
            ->assertCreated()
            ->assertJsonPath('data.agent_id', 7);
    }

    public function test_un_admin_qui_ne_choisit_personne_devient_responsable(): void
    {
        $this->creer([], $this->entetesPour('admin_agence', self::AGENCE, id: 3))
            ->assertCreated()
            ->assertJsonPath('data.agent_id', 3);
    }

    public function test_un_admin_peut_choisir_un_autre_agent(): void
    {
        $reponse = $this->creer(['agent_id' => 12], $this->entetesPour('admin_agence', self::AGENCE, id: 3))
            ->assertCreated()
            ->assertJsonPath('data.agent_id', 12);

        $this->assertDatabaseHas('biens', ['id' => $reponse->json('data.id'), 'agent_id' => 12]);
    }

    public function test_un_agent_id_invalide_est_refuse_avec_un_message(): void
    {
        $admin = $this->entetesPour('admin_agence', self::AGENCE, id: 3);

        $this->creer(['agent_id' => 'abc'], $admin)
            ->assertUnprocessable()
            ->assertJsonPath('errors.agent_id.0', '« agent responsable » doit être un nombre entier.');
        $this->creer(['agent_id' => 0], $admin)->assertUnprocessable()->assertJsonValidationErrors(['agent_id']);
    }

    public function test_une_modification_ne_change_pas_l_agent_responsable(): void
    {
        $bien = $this->creerBien();

        $this->patchJson("/api/biens/{$bien->id}", ['agent_id' => 999, 'titre' => 'Nouveau titre'], $this->entetesPour('admin_agence', self::AGENCE))
            ->assertOk()
            ->assertJsonPath('data.agent_id', null)
            ->assertJsonPath('data.titre', 'Nouveau titre');
    }

    public function test_un_agent_modifie_un_bien_dont_un_autre_agent_est_responsable(): void
    {
        $bien = $this->creerBien();
        $bien->agent_id = 12;
        $bien->save();

        $this->patchJson("/api/biens/{$bien->id}", ['prix' => 7000], $this->entetesPour('agent', self::AGENCE, id: 7))
            ->assertOk()
            ->assertJsonPath('data.prix', '7000.00')
            ->assertJsonPath('data.agent_id', 12);
    }

    /** Envoie un bien valide ; $changements s'ajoute aux champs du corps. */
    private function creer(array $changements, array $entetes)
    {
        return $this->postJson('/api/biens', $changements + [
            'titre' => 'Villa avec jardin',
            'type_bien' => 'villa',
            'transaction' => 'vente',
            'prix' => 2500000,
            'caracteristiques' => ['surface' => 250, 'nb_chambres' => 4],
            'localisation' => ['ville' => 'Rabat', 'latitude' => 34.0209, 'longitude' => -6.8416],
        ], $entetes);
    }
}
