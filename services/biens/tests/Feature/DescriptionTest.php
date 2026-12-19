<?php

namespace Tests\Feature;

use App\Jobs\GenererDescriptionBien;
use App\Services\Description\GenerateurGemini;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreeDesBiens;
use Tests\Concerns\SimuleGemini;
use Tests\TestCase;

/**
 * Rôle : teste la description rédigée par Gemini (texte enregistré, données envoyées) et le repli sur le
 * modèle de phrases quand la clé manque ou que la réponse est refusée.
 * Tickets Jira : IMMO-23, IMMO-21
 */
class DescriptionTest extends TestCase
{
    use CreeDesBiens;
    use RefreshDatabase;
    use SimuleGemini;

    public function test_gemini_repond_la_description_est_enregistree_avec_l_origine_gemini(): void
    {
        $this->geminiRepond('<p>'.preg_replace('/ /', "  \n ", self::TEXTE_VALIDE, 3).'</p>');
        $this->executerLesJobsDeDescription();
        $bien = $this->bienAGenerer();

        GenererDescriptionBien::dispatch($bien->id);

        $bien->refresh();
        $this->assertSame(self::TEXTE_VALIDE, $bien->description);
        $this->assertSame(['redigee', 'auto', 'gemini'], [$bien->statut_description, $bien->mode_description, $bien->generateur_description]);
    }

    public function test_la_requete_ne_contient_que_les_caracteristiques_connues(): void
    {
        $this->geminiRepond();
        $this->executerLesJobsDeDescription();
        $bien = $this->bienAGenerer(
            ['titre' => 'Titre confidentiel', 'description' => 'Ancien texte privé'],
            ['surface' => 85.5, 'nb_chambres' => 2, 'nb_salles_bain' => null, 'ascenseur' => false, 'piscine' => null],
            ['adresse' => '12 rue Cachée', 'quartier' => null, 'latitude' => 33.58501, 'longitude' => -7.63202],
        );
        $bien->agent_id = 4242; // agent_id n'est pas remplissable en masse.
        $bien->save();

        GenererDescriptionBien::dispatch($bien->id);

        Http::assertSent(fn ($requete) => $requete->hasHeader('x-goog-api-key', self::CLE_DE_TEST)
            && $requete->url() === 'https://generativelanguage.googleapis.com/v1beta/interactions');
        $corps = $this->requeteEnvoyee();
        $this->assertSame('gemini-3.5-flash-lite', $corps['model']);
        $this->assertSame(GenerateurGemini::CONSIGNE, $corps['system_instruction']);
        $this->assertSame(['max_output_tokens' => 300], $corps['generation_config']);
        $this->assertArrayNotHasKey('temperature', $corps);

        $envoye = json_encode($corps, JSON_UNESCAPED_UNICODE);
        foreach (['Titre confidentiel', 'Ancien texte privé', '12 rue Cachée', '33.585', '-7.632', '4242', 'Salles de bain', 'Quartier', 'Piscine'] as $interdit) {
            $this->assertStringNotContainsString($interdit, $envoye, "« {$interdit} » ne doit pas être envoyé.");
        }
        foreach (['Type : appartement', 'Transaction : location longue durée', 'Ville : Casablanca', 'Surface : 85.5 m²', 'Chambres : 2', 'Ascenseur : non'] as $attendu) {
            $this->assertStringContainsString($attendu, $corps['input']);
        }
    }

    public function test_sans_cle_le_modele_de_phrases_redige_sans_appeler_gemini(): void
    {
        $this->avecGemini(cle: null);
        Http::fake();
        $this->executerLesJobsDeDescription();
        $bien = $this->bienAGenerer();

        GenererDescriptionBien::dispatch($bien->id);

        Http::assertNothingSent();
        $this->assertRepliSurLeModele($bien);
    }

    public function test_une_reponse_refusee_trop_courte_est_remplacee_par_le_modele_de_phrases(): void
    {
        // Le détail des refus (vide, trop long, lien, @, numéro, nombre de mots) est dans NettoyageDescriptionTest.
        $this->geminiRepond('Appartement de 85 m² à Casablanca, avec deux chambres.');
        $this->executerLesJobsDeDescription();
        $bien = $this->bienAGenerer();

        GenererDescriptionBien::dispatch($bien->id);

        $this->assertRepliSurLeModele($bien);
    }

    public function test_le_texte_est_lu_dans_la_vraie_reponse_de_gemini(): void
    {
        // La fixture est une vraie réponse : une étape « thought » (sans texte), puis l'étape « model_output ».
        $texte = app(GenerateurGemini::class)->extraireTexte($this->fixtureGemini());

        $this->assertStringStartsWith('À vendre, un appartement d\'une surface de 85 m², situé à Casablanca.', $texte);
    }

    public function test_une_reponse_coupee_par_la_limite_de_mots_passe_au_modele_de_phrases(): void
    {
        $this->avecGemini();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['status' => 'incomplete'] + $this->reponseGemini('Cet appartement de 85 m² situé à'))]);
        $this->executerLesJobsDeDescription();
        $bien = $this->bienAGenerer();

        GenererDescriptionBien::dispatch($bien->id);

        $this->assertRepliSurLeModele($bien);
    }

    private function bienAGenerer(array $bien = [], array $caracteristiques = [], array $localisation = [])
    {
        return $this->creerBien($bien + ['mode_description' => 'auto', 'statut_description' => 'a_generer'], $caracteristiques, $localisation);
    }

    private function assertRepliSurLeModele($bien): void
    {
        $bien->refresh();
        $this->assertSame(['redigee', 'modele'], [$bien->statut_description, $bien->generateur_description]);
        $this->assertStringContainsString('Casablanca', $bien->description);
    }
}
