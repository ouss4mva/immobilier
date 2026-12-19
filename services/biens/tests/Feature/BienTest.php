<?php

namespace Tests\Feature;

use App\Events\BienCree;
use App\Events\BienModifie;
use App\Events\BienSupprime;
use App\Models\Bien;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Concerns\CreeDesBiens;
use Tests\TestCase;

/**
 * Rôle : teste le CRUD des annonces et la règle « seuls les agents et admins de l'agence modifient les biens ».
 * Tickets Jira : IMMO-23, IMMO-16, IMMO-15 (une seule agence)
 *
 * L'agent responsable (agent_id) est testé dans AgentResponsableTest.
 */
class BienTest extends TestCase
{
    use CreeDesBiens;
    use RefreshDatabase;

    private const AGENCE = 10;

    // ---------------------------------------------------------------- lecture publique

    public function test_la_liste_publique_ne_montre_que_les_biens_disponibles(): void
    {
        $disponible = $this->creerBien(['statut' => 'disponible']);
        $this->creerBien(['statut' => 'brouillon']);
        $this->creerBien(['statut' => 'vendu']);

        $this->getJson('/api/biens')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $disponible->id)
            ->assertJsonPath('data.0.caracteristiques.surface', '85.00')
            ->assertJsonPath('data.0.localisation.ville', 'Casablanca')
            ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'total']]);
    }

    public function test_un_brouillon_est_introuvable_pour_un_visiteur_et_un_client_mais_visible_par_l_agence(): void
    {
        $brouillon = $this->creerBien(['statut' => 'brouillon']);

        $this->getJson("/api/biens/{$brouillon->id}", $this->sansJeton())->assertNotFound();
        $this->getJson("/api/biens/{$brouillon->id}", $this->entetesPour('client'))->assertNotFound();
        $this->getJson("/api/biens/{$brouillon->id}", $this->entetesPour('agent', self::AGENCE))
            ->assertOk()
            ->assertJsonPath('data.statut', 'brouillon');
    }

    public function test_un_bien_inexistant_renvoie_404(): void
    {
        $this->getJson('/api/biens/999999')->assertNotFound();
    }

    // ---------------------------------------------------------------- authentification

    public function test_creer_un_bien_sans_jeton_renvoie_401(): void
    {
        $this->postJson('/api/biens', $this->donneesValides(), $this->sansJeton())->assertUnauthorized();
    }

    public function test_un_jeton_signe_par_une_autre_cle_renvoie_401(): void
    {
        $fauxJeton = $this->jeton(
            ['sub' => '1', 'role' => 'agent', 'agence_id' => self::AGENCE],
            self::nouvellePaireDeCles()['privee'],
        );

        $this->postJson('/api/biens', $this->donneesValides(), $this->entetesAvecJeton($fauxJeton))->assertUnauthorized();
    }

    public function test_un_jeton_expire_renvoie_401(): void
    {
        $jetonExpire = $this->jeton(['sub' => '1', 'role' => 'agent', 'agence_id' => self::AGENCE, 'exp' => time() - 3600]);

        $this->postJson('/api/biens', $this->donneesValides(), $this->entetesAvecJeton($jetonExpire))->assertUnauthorized();
    }

    // ---------------------------------------------------------------- création

    public function test_un_client_ne_peut_pas_creer_de_bien(): void
    {
        $this->postJson('/api/biens', $this->donneesValides(), $this->entetesPour('client'))->assertForbidden();
        $this->assertSame(0, Bien::count());
    }

    public function test_un_agent_cree_un_bien_avec_caracteristiques_et_localisation(): void
    {
        Event::fake([BienCree::class]);

        $reponse = $this->postJson('/api/biens', $this->donneesValides(), $this->entetesPour('agent', self::AGENCE, id: 7));

        $reponse->assertCreated()
            ->assertJsonMissingPath('data.agence_id')
            ->assertJsonPath('data.agent_id', 7)
            ->assertJsonPath('data.statut', 'brouillon')
            ->assertJsonPath('data.caracteristiques.piscine', true)
            ->assertJsonPath('data.localisation.quartier', 'Maârif');

        $id = $reponse->json('data.id');
        $this->assertDatabaseHas('caracteristiques', ['bien_id' => $id, 'nb_chambres' => 2, 'ascenseur' => true]);
        $this->assertDatabaseHas('localisations', ['bien_id' => $id, 'ville' => 'Casablanca']);
        Event::assertDispatched(BienCree::class, fn (BienCree $e) => $e->bienId === $id && $e->agentId === 7);
    }

    public function test_une_surface_nulle_et_une_localisation_manquante_sont_refusees_avec_le_detail(): void
    {
        $donnees = $this->donneesValides();
        $donnees['caracteristiques']['surface'] = 0;
        unset($donnees['localisation']);

        $reponse = $this->postJson('/api/biens', $donnees, $this->entetesPour('agent', self::AGENCE))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['caracteristiques.surface', 'localisation']);
        $this->assertSame(0, Bien::count());

        // Messages en français : la clé « caracteristiques.surface » contient un point, on lit le tableau.
        $erreurs = $reponse->json('errors');
        $this->assertSame('« surface » doit être supérieur à 0.', $erreurs['caracteristiques.surface'][0]);
        $this->assertSame('Le champ « localisation » est obligatoire.', $erreurs['localisation'][0]);
    }

    public function test_un_bien_ne_peut_pas_etre_cree_directement_vendu(): void
    {
        $this->postJson('/api/biens', ['statut' => 'vendu'] + $this->donneesValides(), $this->entetesPour('agent', self::AGENCE))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['statut']);
    }

    // ---------------------------------------------------------------- modification

    public function test_un_agent_modifie_une_partie_d_un_bien(): void
    {
        Event::fake([BienModifie::class]);
        $bien = $this->creerBien();

        $this->patchJson(
            "/api/biens/{$bien->id}",
            ['prix' => 7200, 'statut' => 'disponible', 'caracteristiques' => ['piscine' => true]],
            $this->entetesPour('agent', self::AGENCE),
        )->assertOk()
            ->assertJsonPath('data.prix', '7200.00')
            ->assertJsonPath('data.statut', 'disponible')
            ->assertJsonPath('data.titre', 'Appartement 3 pièces')
            ->assertJsonPath('data.caracteristiques.piscine', true)
            ->assertJsonPath('data.caracteristiques.nb_chambres', 2);

        Event::assertDispatched(BienModifie::class);
    }

    public function test_un_client_recoit_un_refus_en_modifiant_un_bien(): void
    {
        $bien = $this->creerBien();

        $this->patchJson("/api/biens/{$bien->id}", ['prix' => 1], $this->entetesPour('client'))->assertForbidden();

        $this->assertSame('6500.00', $bien->fresh()->prix);
    }

    public function test_le_refus_passe_avant_la_validation(): void
    {
        $bien = $this->creerBien();

        // Des données invalides ne donnent pas 422 : le client n'apprend rien sur les champs du bien.
        $this->patchJson("/api/biens/{$bien->id}", ['prix' => 0], $this->entetesPour('client'))->assertForbidden();
    }

    // ---------------------------------------------------------------- suppression

    public function test_un_client_ne_peut_pas_supprimer_un_bien(): void
    {
        $bien = $this->creerBien();

        $this->deleteJson("/api/biens/{$bien->id}", [], $this->entetesPour('client'))->assertForbidden();
        $this->assertModelExists($bien);
    }

    public function test_un_agent_supprime_un_bien_et_ses_donnees(): void
    {
        Event::fake([BienSupprime::class]);
        $bien = $this->creerBien();

        $this->deleteJson("/api/biens/{$bien->id}", [], $this->entetesPour('agent', self::AGENCE))->assertNoContent();

        $this->assertModelMissing($bien);
        $this->assertSame(0, DB::table('caracteristiques')->where('bien_id', $bien->id)->count());
        $this->assertSame(0, DB::table('localisations')->where('bien_id', $bien->id)->count());
        Event::assertDispatched(BienSupprime::class, fn (BienSupprime $e) => $e->bienId === $bien->id);
    }

    // ---------------------------------------------------------------- biens de l'agence

    public function test_mes_biens_liste_tous_les_biens_de_l_agence_brouillons_compris(): void
    {
        $brouillon = $this->creerBien(['statut' => 'brouillon']);
        $disponible = $this->creerBien(['statut' => 'disponible']);

        $reponse = $this->getJson('/api/biens/mes-biens', $this->entetesPour('agent', self::AGENCE))
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertEqualsCanonicalizing([$brouillon->id, $disponible->id], array_column($reponse->json('data'), 'id'));
    }

    public function test_un_client_n_a_pas_de_liste_mes_biens(): void
    {
        $this->getJson('/api/biens/mes-biens', $this->entetesPour('client'))->assertForbidden();
    }

    // ---------------------------------------------------------------- outils

    private function donneesValides(): array
    {
        return [
            'titre' => 'Appartement 3 pièces lumineux',
            'type_bien' => 'appartement',
            'transaction' => 'location_longue',
            'prix' => 6500,
            'caracteristiques' => [
                'surface' => 85,
                'nb_chambres' => 2,
                'nb_salles_bain' => 1,
                'etage' => 3,
                'ascenseur' => true,
                'piscine' => true,
            ],
            'localisation' => [
                'ville' => 'Casablanca',
                'quartier' => 'Maârif',
                'latitude' => 33.5850,
                'longitude' => -7.6320,
            ],
        ];
    }
}
