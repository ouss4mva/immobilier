<?php

namespace Tests\Feature;

use App\Models\Modele3d;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreeDesBiens;
use Tests\Concerns\EnvoieDesModeles3d;
use Tests\TestCase;

/**
 * Rôle : teste la publication, la liste et la suppression des modèles 3D.
 * Tickets Jira : IMMO-23, IMMO-20
 */
class Modele3dPublicationTest extends TestCase
{
    use CreeDesBiens;
    use EnvoieDesModeles3d;
    use RefreshDatabase;

    private const AGENCE_A = 10;

    private const AGENCE_B = 20;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('modeles3d.disque'));
    }

    public function test_publier_puis_depublier_un_modele(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $modele = $this->creerModele($bien);
        $entetes = $this->entetesPour('agent', self::AGENCE_A);

        $this->patchJson("/api/biens/{$bien->id}/modeles-3d/{$modele->id}/publier", [], $entetes)
            ->assertOk()
            ->assertJsonPath('data.statut', 'publie');

        $this->patchJson("/api/biens/{$bien->id}/modeles-3d/{$modele->id}/depublier", [], $entetes)
            ->assertOk()
            ->assertJsonPath('data.statut', 'a_valider');
    }

    public function test_un_seul_modele_publie_par_type_et_par_bien(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $ancien = $this->creerModele($bien, 'interieur', 'publie');
        $exterieur = $this->creerModele($bien, 'exterieur', 'publie');
        $nouveau = $this->creerModele($bien, 'interieur');

        $this->patchJson("/api/biens/{$bien->id}/modeles-3d/{$nouveau->id}/publier", [], $this->entetesPour('agent', self::AGENCE_A))
            ->assertOk();

        $this->assertSame('publie', $nouveau->fresh()->statut);
        $this->assertSame('a_valider', $ancien->fresh()->statut, 'L’ancien modèle intérieur est dépublié.');
        $this->assertSame('publie', $exterieur->fresh()->statut, 'Le modèle extérieur n’est pas touché.');
    }

    public function test_le_visiteur_ne_voit_pas_les_modeles_non_publies(): void
    {
        $bien = $this->creerBien(self::AGENCE_A, ['statut' => 'disponible']);
        $publie = $this->creerModele($bien, 'interieur', 'publie');
        $this->creerModele($bien, 'exterieur');

        $this->getJson("/api/biens/{$bien->id}/modeles-3d", $this->sansJeton())
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $publie->id);

        // Une autre agence est un visiteur comme les autres ; l'agence propriétaire voit tout.
        $this->getJson("/api/biens/{$bien->id}/modeles-3d", $this->entetesPour('agent', self::AGENCE_B))->assertJsonCount(1, 'data');
        $this->getJson("/api/biens/{$bien->id}/modeles-3d", $this->entetesPour('agent', self::AGENCE_A))->assertJsonCount(2, 'data');
    }

    public function test_un_bien_sans_aucune_vue_exterieure_renvoie_une_liste_vide_sans_erreur(): void
    {
        $bien = $this->creerBien(self::AGENCE_A, ['statut' => 'disponible']);

        $this->getJson("/api/biens/{$bien->id}/modeles-3d", $this->sansJeton())
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_les_modeles_d_un_brouillon_sont_caches_aux_visiteurs_404(): void
    {
        $brouillon = $this->creerBien(self::AGENCE_A, ['statut' => 'brouillon']);
        $this->creerModele($brouillon, 'interieur', 'publie');

        $this->getJson("/api/biens/{$brouillon->id}/modeles-3d", $this->sansJeton())->assertNotFound();
        $this->getJson("/api/biens/{$brouillon->id}/modeles-3d", $this->entetesPour('agent', self::AGENCE_A))->assertJsonCount(1, 'data');
    }

    public function test_une_agence_etrangere_ne_peut_ni_publier_ni_supprimer_403(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $modele = $this->creerModele($bien);
        $etrangere = $this->entetesPour('agent', self::AGENCE_B);

        $this->patchJson("/api/biens/{$bien->id}/modeles-3d/{$modele->id}/publier", [], $etrangere)->assertForbidden();
        $this->deleteJson("/api/biens/{$bien->id}/modeles-3d/{$modele->id}", [], $etrangere)->assertForbidden();

        $this->assertSame('a_valider', $modele->fresh()->statut);
    }

    public function test_supprimer_un_modele_efface_la_ligne_et_le_fichier(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $modele = $this->creerModele($bien, 'exterieur', 'publie');

        $this->deleteJson("/api/biens/{$bien->id}/modeles-3d/{$modele->id}", [], $this->entetesPour('agent', self::AGENCE_A))
            ->assertNoContent();

        $this->assertSame(0, Modele3d::count());
        Storage::disk(config('modeles3d.disque'))->assertMissing($modele->fichier_glb);
    }

    public function test_un_modele_d_un_autre_bien_renvoie_404(): void
    {
        $bien = $this->creerBien(self::AGENCE_A);
        $autreBien = $this->creerBien(self::AGENCE_A);
        $modele = $this->creerModele($autreBien);

        $this->patchJson("/api/biens/{$bien->id}/modeles-3d/{$modele->id}/publier", [], $this->entetesPour('agent', self::AGENCE_A))
            ->assertNotFound();
    }
}
