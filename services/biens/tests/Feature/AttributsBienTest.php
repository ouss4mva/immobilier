<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Rôle : vérifie qu'un bien saisi par l'agence a les mêmes attributs que les biens de démonstration du CSV.
 * Tickets Jira : IMMO-15, IMMO-23
 */
class AttributsBienTest extends TestCase
{
    use RefreshDatabase;

    private const AGENCE = 1;

    public function test_un_terrain_saisi_sans_chambres_ni_equipements_les_garde_vides_et_non_a_zero(): void
    {
        $reponse = $this->creer([
            'type_bien' => 'terrain', 'transaction' => 'vente', 'prix' => 900000,
            'caracteristiques' => ['surface' => 1200],
        ])->assertCreated();

        $reponse->assertJsonPath('data.caracteristiques.nb_chambres', null)
            ->assertJsonPath('data.caracteristiques.nb_salles_bain', null)
            ->assertJsonPath('data.caracteristiques.ascenseur', null)
            ->assertJsonPath('data.caracteristiques.piscine', null);
        $this->assertDatabaseHas('caracteristiques', ['bien_id' => $reponse->json('data.id'), 'nb_chambres' => null, 'jardin' => null]);
    }

    public function test_une_location_a_la_nuit_garde_ses_voyageurs_son_anciennete_et_sa_terrasse(): void
    {
        $this->creer([
            'transaction' => 'location_courte', 'prix' => 750,
            'caracteristiques' => [
                'surface' => 60, 'nb_chambres' => 2, 'nb_voyageurs_max' => 4,
                'anciennete' => '10-20 ans', 'terrasse' => true, 'etat' => 'bon_etat',
            ],
        ])->assertCreated()
            ->assertJsonPath('data.caracteristiques.nb_voyageurs_max', 4)
            ->assertJsonPath('data.caracteristiques.anciennete', '10-20 ans')
            ->assertJsonPath('data.caracteristiques.terrasse', true)
            ->assertJsonPath('data.caracteristiques.nb_salles_bain', null);
    }

    public function test_un_bien_saisi_par_l_agence_recoit_une_reference_et_la_source_agence(): void
    {
        $sansTexte = $this->creer()->assertCreated();
        $id = $sansTexte->json('data.id');

        $sansTexte->assertJsonPath('data.reference', sprintf('AG-%05d', $id))
            ->assertJsonPath('data.source', 'agence')
            ->assertJsonPath('data.mode_description', 'auto')
            ->assertJsonPath('data.statut_description', 'a_generer');

        $this->creer(['description' => 'Bel appartement traversant.'])
            ->assertJsonPath('data.mode_description', 'manuel')
            ->assertJsonPath('data.statut_description', 'redigee');
    }

    public function test_ecrire_la_description_d_un_bien_la_marque_redigee(): void
    {
        $id = $this->creer()->json('data.id');

        $this->patchJson("/api/biens/{$id}", ['description' => 'Vue sur mer.'], $this->entetesPour('admin_agence', self::AGENCE))
            ->assertOk()
            ->assertJsonPath('data.mode_description', 'manuel')
            ->assertJsonPath('data.statut_description', 'redigee');
    }

    public function test_une_anciennete_inconnue_et_une_annee_future_sont_refusees(): void
    {
        $this->creer(['caracteristiques' => [
            'surface' => 80, 'anciennete' => '100 ans', 'annee_construction' => (int) date('Y') + 1, 'nb_voyageurs_max' => 0,
        ]])->assertUnprocessable()->assertJsonValidationErrors([
            'caracteristiques.anciennete', 'caracteristiques.annee_construction', 'caracteristiques.nb_voyageurs_max',
        ]);
    }

    /** Crée un bien avec l'agence de l'application ; $changements remplace les valeurs par défaut. */
    private function creer(array $changements = []): \Illuminate\Testing\TestResponse
    {
        $donnees = $changements + [
            'titre' => 'Appartement de démonstration',
            'type_bien' => 'appartement',
            'transaction' => 'vente',
            'prix' => 1200000,
            'caracteristiques' => ['surface' => 80],
            'localisation' => ['ville' => 'Casablanca', 'latitude' => 33.5850, 'longitude' => -7.6320],
        ];

        return $this->postJson('/api/biens', $donnees, $this->entetesPour('admin_agence', self::AGENCE));
    }
}
