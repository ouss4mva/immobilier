<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreeDesBiens;
use Tests\TestCase;

/**
 * Rôle : teste les filtres de recherche, seuls et combinés.
 * Tickets Jira : IMMO-23, IMMO-17
 */
class RechercheBienTest extends TestCase
{
    use CreeDesBiens;
    use RefreshDatabase;

    /** @var array<string, int> identifiants du catalogue, par nom court */
    private array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Catalogue : chaque bien est écarté de la recherche combinée par une raison différente.
        $this->ajouter('maarif', ['prix' => 6000], ['surface' => 85, 'nb_chambres' => 2, 'ascenseur' => true, 'parking' => true], ['quartier' => 'Maârif']);
        $this->ajouter('anfa_cher', ['prix' => 9000], ['surface' => 120, 'nb_chambres' => 3, 'ascenseur' => true, 'piscine' => true], ['quartier' => 'Anfa']);
        $this->ajouter('maarif_sans_ascenseur', ['prix' => 5500], ['surface' => 70, 'nb_chambres' => 2], ['quartier' => 'Maârif']);
        $this->ajouter('villa_a_vendre', ['type_bien' => 'villa', 'transaction' => 'vente', 'prix' => 2500000], ['surface' => 300, 'nb_chambres' => 5, 'piscine' => true, 'parking' => true], ['ville' => 'Marrakech', 'quartier' => 'Palmeraie']);
        $this->ajouter('studio_rabat', ['type_bien' => 'studio', 'transaction' => 'location_courte', 'prix' => 500], ['surface' => 30, 'nb_chambres' => 0, 'ascenseur' => true], ['ville' => 'Rabat', 'quartier' => 'Agdal']);
        $this->ajouter('brouillon_maarif', ['prix' => 6200, 'statut' => 'brouillon'], ['surface' => 90, 'nb_chambres' => 2, 'ascenseur' => true], ['quartier' => 'Maârif']);
    }

    /** Critère de fin d'IMMO-17 : plusieurs filtres combinés renvoient les bons biens. */
    public function test_plusieurs_filtres_combines_renvoient_les_bons_biens(): void
    {
        $this->rechercher([
            'transaction' => 'location_longue',
            'ville' => 'Casablanca',
            'chambres_min' => 2,
            'ascenseur' => 1,
            'prix_max' => 8000,
        ])->assertOk()->assertJsonPath('meta.total', 1);

        $this->assertResultats(['maarif'], [
            'transaction' => 'location_longue', 'ville' => 'Casablanca', 'chambres_min' => 2, 'ascenseur' => 1, 'prix_max' => 8000,
        ]);
    }

    public function test_sans_filtre_seuls_les_biens_disponibles_sont_renvoyes(): void
    {
        $this->assertResultats(['maarif', 'anfa_cher', 'maarif_sans_ascenseur', 'villa_a_vendre', 'studio_rabat'], []);
    }

    public function test_louer_regroupe_location_courte_et_longue_et_acheter_ne_renvoie_que_la_vente(): void
    {
        $this->assertResultats(['maarif', 'anfa_cher', 'maarif_sans_ascenseur', 'studio_rabat'], ['transaction' => 'location']);
        $this->assertResultats(['studio_rabat'], ['transaction' => 'location_courte']);
        $this->assertResultats(['villa_a_vendre'], ['transaction' => 'vente']);
    }

    public function test_le_prix_filtre_entre_un_minimum_et_un_maximum_inclus(): void
    {
        $this->assertResultats(['maarif', 'maarif_sans_ascenseur'], ['transaction' => 'location_longue', 'prix_min' => 5500, 'prix_max' => 6000]);
        $this->assertResultats(['anfa_cher'], ['transaction' => 'location_longue', 'prix_min' => 9000]);
        $this->assertResultats(['villa_a_vendre'], ['transaction' => 'vente', 'prix_min' => 9000]);
    }

    /** IMMO-15 : un prix de vente, un loyer par mois et un prix par nuit ne se comparent pas entre eux. */
    public function test_un_prix_sans_transaction_ou_avec_louer_est_refuse_avec_un_message(): void
    {
        $message = 'Choisissez Acheter, Louer au mois ou Louer à la nuit pour filtrer par prix.';

        $this->rechercher(['prix_max' => 1000])->assertUnprocessable()->assertJsonValidationErrors(['prix_max' => $message]);
        $this->rechercher(['transaction' => 'location', 'prix_min' => 500])->assertUnprocessable()->assertJsonValidationErrors(['prix_min' => $message]);
    }

    public function test_la_surface_et_les_chambres_filtrent_sur_les_caracteristiques(): void
    {
        $this->assertResultats(['anfa_cher', 'villa_a_vendre'], ['surface_min' => 100]);
        $this->assertResultats(['maarif_sans_ascenseur', 'studio_rabat'], ['surface_max' => 80]);
        $this->assertResultats(['anfa_cher', 'villa_a_vendre'], ['chambres_min' => 3]);
    }

    public function test_le_quartier_ignore_la_casse_et_les_accents(): void
    {
        $this->assertResultats(['maarif', 'maarif_sans_ascenseur'], ['ville' => 'casablanca', 'quartier' => 'maarif']);
    }

    public function test_un_equipement_coche_filtre_et_decoche_ne_filtre_pas(): void
    {
        // « true » est ce qu'envoie une URL ; « 0 » veut dire « peu importe ».
        $this->assertResultats(['anfa_cher', 'villa_a_vendre'], ['piscine' => 'true']);
        $this->assertResultats(['maarif', 'villa_a_vendre'], ['parking' => '1']);
        $this->assertResultats(['maarif', 'anfa_cher', 'maarif_sans_ascenseur', 'villa_a_vendre', 'studio_rabat'], ['ascenseur' => '0']);
    }

    public function test_les_liens_de_pagination_gardent_les_filtres(): void
    {
        $lien = $this->rechercher(['ville' => 'Casablanca', 'ascenseur' => 1])->assertOk()->json('links.first');

        $this->assertStringContainsString('ville=Casablanca', $lien);
        $this->assertStringContainsString('ascenseur=1', $lien);
    }

    public function test_des_filtres_incoherents_sont_refuses_avec_un_message(): void
    {
        $this->rechercher(['transaction' => 'location_longue', 'prix_min' => 9000, 'prix_max' => 5000])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['prix_max' => 'Le prix maximum doit être supérieur ou égal au prix minimum.']);

        $this->rechercher(['transaction' => 'echange', 'ascenseur' => 'peut-etre', 'chambres_min' => -1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['transaction', 'ascenseur', 'chambres_min']);
    }

    public function test_un_maximum_seul_est_accepte(): void
    {
        $this->assertResultats(['studio_rabat'], ['transaction' => 'location_courte', 'prix_max' => 1000]);
    }

    public function test_une_surface_maximum_inferieure_au_minimum_est_refusee_avec_un_message(): void
    {
        $this->rechercher(['surface_min' => 100, 'surface_max' => 50])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['surface_max' => 'La surface maximum doit être supérieure ou égale à la surface minimum.']);
    }

    public function test_un_prix_negatif_est_refuse(): void
    {
        $this->rechercher(['transaction' => 'vente', 'prix_min' => -1])->assertUnprocessable()->assertJsonValidationErrors(['prix_min']);
        $this->rechercher(['transaction' => 'vente', 'prix_max' => -1])->assertUnprocessable()->assertJsonValidationErrors(['prix_max']);
    }

    public function test_un_quartier_de_plus_de_100_caracteres_est_refuse(): void
    {
        $this->rechercher(['quartier' => str_repeat('a', 101)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quartier']);

        // 100 caractères : la limite de la colonne quartier, encore acceptée.
        $this->rechercher(['quartier' => str_repeat('a', 100)])->assertOk();
    }

    public function test_le_quartier_sans_ville_cherche_dans_toutes_les_villes(): void
    {
        // Même nom de quartier dans deux villes : sans ville, les deux sont renvoyés.
        $this->ajouter('centre_tanger', [], [], ['ville' => 'Tanger', 'quartier' => 'Centre-ville']);
        $this->ajouter('centre_fes', [], [], ['ville' => 'Fès', 'quartier' => 'Centre-ville']);

        $this->assertResultats(['centre_tanger', 'centre_fes'], ['quartier' => 'centre-ville']);
        $this->assertResultats(['maarif', 'maarif_sans_ascenseur'], ['quartier' => 'Maârif']);
    }

    // ---------------------------------------------------------------- outils

    private function ajouter(string $nom, array $bien, array $caracteristiques, array $localisation): void
    {
        $this->ids[$nom] = $this->creerBien(10, $bien + ['statut' => 'disponible'], $caracteristiques, $localisation)->id;
    }

    private function rechercher(array $filtres): TestResponse
    {
        return $this->getJson('/api/biens/recherche?'.http_build_query($filtres));
    }

    /** Vérifie que la recherche renvoie exactement ces biens (dans n'importe quel ordre). */
    private function assertResultats(array $nomsAttendus, array $filtres): void
    {
        $recus = $this->rechercher($filtres)->assertOk()->json('data.*.id');
        $attendus = array_map(fn (string $nom) => $this->ids[$nom], $nomsAttendus);

        sort($recus);
        sort($attendus);
        $this->assertSame($attendus, $recus, 'Filtres : '.json_encode($filtres));
    }
}
