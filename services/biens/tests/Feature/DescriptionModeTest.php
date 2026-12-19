<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreeDesBiens;
use Tests\Concerns\SimuleGemini;
use Tests\TestCase;

/**
 * Rôle : teste le choix « auto » ou « manuel » à la création, le passage d'auto à manuel et la commande artisan.
 * Tickets Jira : IMMO-23, IMMO-21
 */
class DescriptionModeTest extends TestCase
{
    use CreeDesBiens;
    use RefreshDatabase;
    use SimuleGemini;

    public function test_en_mode_auto_le_bien_est_cree_puis_sa_description_generee(): void
    {
        $this->geminiRepond();
        $this->executerLesJobsDeDescription();

        $id = $this->creer(['mode_description' => 'auto', 'description' => 'Ignorée en mode auto.'])
            ->assertCreated()
            ->json('data.id');

        Http::assertSentCount(1);
        $this->assertDatabaseHas('biens', ['id' => $id, 'mode_description' => 'auto', 'statut_description' => 'redigee',
            'generateur_description' => 'gemini', 'description' => self::TEXTE_VALIDE]);
    }

    public function test_en_mode_manuel_aucune_requete_ne_part_et_la_description_est_obligatoire(): void
    {
        $this->geminiRepond();
        $this->executerLesJobsDeDescription();

        $this->creer(['mode_description' => 'manuel'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.description.0', 'Écrivez la description (au moins 30 caractères), ou choisissez « Générée automatiquement ».');
        $this->creer(['mode_description' => 'manuel', 'description' => 'Trop court.'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.description.0', '« description » doit contenir au moins 30 caractères.');
        $this->creer(['mode_description' => 'manuel', 'description' => self::TEXTE_VALIDE])
            ->assertCreated()
            ->assertJsonPath('data.statut_description', 'redigee')
            ->assertJsonPath('data.generateur_description', null)
            ->assertJsonPath('data.description', self::TEXTE_VALIDE);

        Http::assertNothingSent();
    }

    public function test_un_mode_inconnu_est_refuse(): void
    {
        $this->creer(['mode_description' => 'ia'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.mode_description.0', 'La valeur choisie pour « mode de description » n’est pas proposée.');
    }

    public function test_passer_d_auto_a_manuel_garde_le_texte_genere_pour_le_retoucher(): void
    {
        Http::fake();
        $bien = $this->creerBien(['description' => self::TEXTE_VALIDE, 'mode_description' => 'auto',
            'statut_description' => 'redigee', 'generateur_description' => 'gemini']);

        $this->patchJson("/api/biens/{$bien->id}", ['mode_description' => 'manuel'], $this->entetesPour('agent', 1))
            ->assertOk()
            ->assertJsonPath('data.mode_description', 'manuel')
            ->assertJsonPath('data.generateur_description', null)
            ->assertJsonPath('data.description', self::TEXTE_VALIDE);

        Http::assertNothingSent();
    }

    public function test_passer_en_manuel_sans_texte_existant_demande_la_description(): void
    {
        $bien = $this->creerBien(['mode_description' => 'auto', 'statut_description' => 'a_generer']);

        $this->patchJson("/api/biens/{$bien->id}", ['mode_description' => 'manuel'], $this->entetesPour('agent', 1))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('description');
    }

    public function test_la_commande_redige_les_descriptions_en_attente_avec_le_modele_par_defaut(): void
    {
        Http::fake();
        $this->executerLesJobsDeDescription();
        $enAttente = $this->creerBien(['mode_description' => 'auto', 'statut_description' => 'a_generer']);
        $manuel = $this->creerBien(['description' => 'Texte de l’agence.', 'mode_description' => 'manuel', 'statut_description' => 'redigee']);

        $this->artisan('biens:generer-descriptions', ['--limit' => 5])
            ->expectsOutputToContain("Bien {$enAttente->id} : redigee (modele)")
            ->expectsOutputToContain('1 biens traités : 0 par Gemini, 1 par le modèle de phrases, 0 encore en attente.')
            ->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame('modele', $enAttente->fresh()->generateur_description);
        $this->assertSame('Texte de l’agence.', $manuel->fresh()->description);
    }

    private function creer(array $changements = []): TestResponse
    {
        return $this->postJson('/api/biens', $changements + [
            'titre' => 'Appartement de démonstration',
            'type_bien' => 'appartement',
            'transaction' => 'vente',
            'prix' => 1200000,
            'caracteristiques' => ['surface' => 80],
            'localisation' => ['ville' => 'Casablanca', 'latitude' => 33.5850, 'longitude' => -7.6320],
        ], $this->entetesPour('agent', 1));
    }
}
