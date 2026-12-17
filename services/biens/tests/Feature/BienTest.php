<?php

namespace Tests\Feature;

use App\Events\BienCree;
use App\Events\BienModifie;
use App\Events\BienSupprime;
use App\Models\Bien;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Rôle : teste le CRUD des annonces et la règle « une agence ne touche pas aux biens d'une autre ».
 * Tickets Jira : IMMO-23, IMMO-16
 */
class BienTest extends TestCase
{
    use RefreshDatabase;

    private const AGENCE_A = 10;

    private const AGENCE_B = 20;

    // ---------------------------------------------------------------- lecture publique

    public function test_la_liste_publique_ne_montre_que_les_biens_disponibles(): void
    {
        $disponible = $this->creerBien(self::AGENCE_A, ['statut' => 'disponible']);
        $this->creerBien(self::AGENCE_A, ['statut' => 'brouillon']);
        $this->creerBien(self::AGENCE_B, ['statut' => 'vendu']);

        $this->getJson('/api/biens')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $disponible->id)
            ->assertJsonPath('data.0.caracteristiques.surface', '85.00')
            ->assertJsonPath('data.0.localisation.ville', 'Casablanca')
            ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'total']]);
    }

    public function test_un_brouillon_est_introuvable_pour_un_visiteur_et_une_autre_agence_mais_visible_par_la_sienne(): void
    {
        $brouillon = $this->creerBien(self::AGENCE_A, ['statut' => 'brouillon']);

        $this->getJson("/api/biens/{$brouillon->id}", $this->sansJeton())->assertNotFound();
        $this->getJson("/api/biens/{$brouillon->id}", $this->entetesPour('agent', self::AGENCE_B))->assertNotFound();
        $this->getJson("/api/biens/{$brouillon->id}", $this->entetesPour('agent', self::AGENCE_A))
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
            ['sub' => '1', 'role' => 'agent', 'agence_id' => self::AGENCE_A],
            self::nouvellePaireDeCles()['privee'],
        );

        $this->postJson('/api/biens', $this->donneesValides(), $this->entetesAvecJeton($fauxJeton))->assertUnauthorized();
    }

    public function test_un_jeton_expire_renvoie_401(): void
    {
        $jetonExpire = $this->jeton(['sub' => '1', 'role' => 'agent', 'agence_id' => self::AGENCE_A, 'exp' => time() - 3600]);

        $this->postJson('/api/biens', $this->donneesValides(), $this->entetesAvecJeton($jetonExpire))->assertUnauthorized();
    }

    // ---------------------------------------------------------------- création

    public function test_un_client_ne_peut_pas_creer_de_bien(): void
    {
        $this->postJson('/api/biens', $this->donneesValides(), $this->entetesPour('client'))->assertForbidden();
        $this->assertSame(0, Bien::count());
    }

    public function test_un_agent_cree_un_bien_pour_son_agence_avec_caracteristiques_et_localisation(): void
    {
        Event::fake([BienCree::class]);

        // agence_id et agent_id envoyés dans le corps sont ignorés : le propriétaire vient du jeton.
        $reponse = $this->postJson(
            '/api/biens',
            $this->donneesValides() + ['agence_id' => self::AGENCE_B, 'agent_id' => 999],
            $this->entetesPour('agent', self::AGENCE_A, id: 7),
        );

        $reponse->assertCreated()
            ->assertJsonPath('data.agence_id', self::AGENCE_A)
            ->assertJsonPath('data.agent_id', 7)
            ->assertJsonPath('data.statut', 'brouillon')
            ->assertJsonPath('data.caracteristiques.piscine', true)
            ->assertJsonPath('data.localisation.quartier', 'Maârif');

        $id = $reponse->json('data.id');
        $this->assertDatabaseHas('caracteristiques', ['bien_id' => $id, 'nb_chambres' => 2, 'ascenseur' => true]);
        $this->assertDatabaseHas('localisations', ['bien_id' => $id, 'ville' => 'Casablanca']);
        Event::assertDispatched(BienCree::class, fn (BienCree $e) => $e->bienId === $id && $e->agenceId === self::AGENCE_A);
    }

    public function test_un_admin_d_agence_cree_un_bien_sans_agent_responsable(): void
    {
        $this->postJson('/api/biens', $this->donneesValides(), $this->entetesPour('admin_agence', self::AGENCE_A, id: 3))
            ->assertCreated()
            ->assertJsonPath('data.agence_id', self::AGENCE_A)
            ->assertJsonPath('data.agent_id', null);
    }

    public function test_une_surface_nulle_et_une_localisation_manquante_sont_refusees_avec_le_detail(): void
    {
        $donnees = $this->donneesValides();
        $donnees['caracteristiques']['surface'] = 0;
        unset($donnees['localisation']);

        $this->postJson('/api/biens', $donnees, $this->entetesPour('agent', self::AGENCE_A))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['caracteristiques.surface', 'localisation']);
        $this->assertSame(0, Bien::count());
    }

    public function test_un_bien_ne_peut_pas_etre_cree_directement_vendu(): void
    {
        $this->postJson('/api/biens', ['statut' => 'vendu'] + $this->donneesValides(), $this->entetesPour('agent', self::AGENCE_A))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['statut']);
    }

    // ---------------------------------------------------------------- modification

    public function test_l_agence_proprietaire_modifie_une_partie_de_son_bien(): void
    {
        Event::fake([BienModifie::class]);
        $bien = $this->creerBien(self::AGENCE_A);

        $this->patchJson(
            "/api/biens/{$bien->id}",
            ['prix' => 7200, 'statut' => 'disponible', 'caracteristiques' => ['piscine' => true]],
            $this->entetesPour('agent', self::AGENCE_A),
        )->assertOk()
            ->assertJsonPath('data.prix', '7200.00')
            ->assertJsonPath('data.statut', 'disponible')
            ->assertJsonPath('data.titre', 'Appartement 3 pièces')
            ->assertJsonPath('data.caracteristiques.piscine', true)
            ->assertJsonPath('data.caracteristiques.nb_chambres', 2);

        Event::assertDispatched(BienModifie::class);
    }

    /** Critère de fin d'IMMO-16. */
    public function test_l_agence_a_recoit_un_refus_en_modifiant_un_bien_de_l_agence_b(): void
    {
        $bienDeB = $this->creerBien(self::AGENCE_B);

        $this->patchJson("/api/biens/{$bienDeB->id}", ['prix' => 1], $this->entetesPour('admin_agence', self::AGENCE_A))
            ->assertForbidden();

        $this->assertSame('6500.00', $bienDeB->fresh()->prix);
    }

    public function test_le_refus_passe_avant_la_validation(): void
    {
        $bienDeB = $this->creerBien(self::AGENCE_B);

        // Des données invalides ne donnent pas 422 : l'agence A n'apprend rien sur le bien de B.
        $this->patchJson("/api/biens/{$bienDeB->id}", ['prix' => 0], $this->entetesPour('agent', self::AGENCE_A))
            ->assertForbidden();
    }

    public function test_une_agence_ne_peut_pas_donner_son_bien_a_une_autre_agence(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);

        $this->patchJson("/api/biens/{$bien->id}", ['agence_id' => self::AGENCE_B, 'titre' => 'Nouveau titre'], $this->entetesPour('agent', self::AGENCE_A))
            ->assertOk()
            ->assertJsonPath('data.agence_id', self::AGENCE_A)
            ->assertJsonPath('data.titre', 'Nouveau titre');
    }

    // ---------------------------------------------------------------- suppression

    public function test_l_agence_a_ne_peut_pas_supprimer_un_bien_de_l_agence_b(): void
    {
        $bienDeB = $this->creerBien(self::AGENCE_B);

        $this->deleteJson("/api/biens/{$bienDeB->id}", [], $this->entetesPour('agent', self::AGENCE_A))->assertForbidden();
        $this->assertModelExists($bienDeB);
    }

    public function test_l_agence_proprietaire_supprime_son_bien_et_ses_donnees(): void
    {
        Event::fake([BienSupprime::class]);
        $bien = $this->creerBien(self::AGENCE_A);

        $this->deleteJson("/api/biens/{$bien->id}", [], $this->entetesPour('agent', self::AGENCE_A))->assertNoContent();

        $this->assertModelMissing($bien);
        $this->assertSame(0, DB::table('caracteristiques')->where('bien_id', $bien->id)->count());
        $this->assertSame(0, DB::table('localisations')->where('bien_id', $bien->id)->count());
        Event::assertDispatched(BienSupprime::class, fn (BienSupprime $e) => $e->bienId === $bien->id);
    }

    // ---------------------------------------------------------------- biens de mon agence

    public function test_mes_biens_ne_liste_que_les_biens_de_mon_agence_brouillons_compris(): void
    {
        $brouillonDeA = $this->creerBien(self::AGENCE_A, ['statut' => 'brouillon']);
        $this->creerBien(self::AGENCE_B, ['statut' => 'disponible']);

        $this->getJson('/api/biens/mes-biens', $this->entetesPour('agent', self::AGENCE_A))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $brouillonDeA->id);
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

    private function creerBien(int $agenceId, array $valeurs = []): Bien
    {
        $bien = new Bien($valeurs + [
            'titre' => 'Appartement 3 pièces',
            'type_bien' => 'appartement',
            'transaction' => 'location_longue',
            'prix' => 6500,
        ]);
        $bien->agence_id = $agenceId;
        $bien->save();
        $bien->caracteristique()->create(['surface' => 85, 'nb_chambres' => 2, 'nb_salles_bain' => 1]);
        $bien->localisation()->create(['ville' => 'Casablanca', 'latitude' => 33.5850, 'longitude' => -7.6320]);

        return $bien;
    }
}
