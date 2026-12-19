<?php

namespace Tests\Feature;

use App\Services\Description\GenerateurModele;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreeDesBiens;
use Tests\TestCase;

/**
 * Rôle : teste le modèle de phrases : textes propres au type de bien, aucune phrase pour une valeur inconnue,
 * même bien = même texte, et aucun superlatif.
 * Tickets Jira : IMMO-23, IMMO-21
 */
class GenerateurModeleTest extends TestCase
{
    use CreeDesBiens;
    use RefreshDatabase;

    public function test_un_terrain_un_appartement_et_une_location_a_la_nuit_ont_des_textes_differents(): void
    {
        $terrain = $this->texte(['type_bien' => 'terrain', 'transaction' => 'vente'], ['surface' => 500, 'nb_chambres' => null, 'nb_salles_bain' => null]);
        $appartement = $this->texte(['transaction' => 'vente'], ['etage' => 3, 'ascenseur' => true, 'parking' => true, 'etat' => 'bon_etat']);
        $nuit = $this->texte(['type_bien' => 'studio', 'transaction' => 'location_courte'], ['nb_voyageurs_max' => 4]);

        $this->assertStringContainsString('500 m²', $terrain);
        $this->assertStringNotContainsString('chambre', $terrain);
        $this->assertStringContainsString('2 chambres', $appartement);
        $this->assertStringContainsString('au 3e étage', $appartement);
        $this->assertStringContainsString('ascenseur', $appartement);
        $this->assertStringContainsString('à la nuit', $nuit);
        $this->assertStringContainsString('4 voyageurs au maximum', $nuit);
        $this->assertCount(3, array_unique([$terrain, $appartement, $nuit]));
    }

    public function test_une_caracteristique_inconnue_ne_produit_aucune_phrase(): void
    {
        $texte = $this->texte([], [
            'nb_chambres' => null, 'nb_salles_bain' => null, 'etage' => null, 'etat' => null, 'anciennete' => null,
            'ascenseur' => false, 'terrasse' => null, 'parking' => null, 'jardin' => null, 'piscine' => null,
        ], ['quartier' => null]);

        foreach (['chambre', 'salle', 'étage', 'quartier', 'ascenseur', 'Équipements', 'dispose', 'comprend', 'État', 'état', 'bâtiment'] as $absent) {
            $this->assertStringNotContainsString($absent, $texte, "« {$absent} » ne doit pas apparaître.");
        }
        $this->assertStringContainsString('Casablanca', $texte);
        $this->assertStringContainsString('85 m²', $texte);
    }

    public function test_un_meme_bien_donne_toujours_le_meme_texte_et_les_biens_varient(): void
    {
        $generateur = app(GenerateurModele::class);
        $premier = $this->creerBien(['transaction' => 'vente'], ['parking' => true], ['quartier' => 'Maarif']);
        $second = $this->creerBien(['transaction' => 'vente'], ['parking' => true], ['quartier' => 'Maarif']);

        $this->assertSame($generateur->generer($premier), $generateur->generer($premier->fresh()));
        $this->assertNotSame($generateur->generer($premier), $generateur->generer($second));
    }

    public function test_aucun_superlatif_n_est_ajoute(): void
    {
        $texte = $this->texte(['type_bien' => 'villa', 'transaction' => 'vente'], [
            'piscine' => true, 'jardin' => true, 'terrasse' => true, 'etat' => 'neuf', 'anciennete' => 'Moins d\'un an',
        ], ['quartier' => 'Anfa']);

        foreach (['magnifique', 'superbe', 'exceptionnel', 'idéal', 'luxueux', 'lumineux', 'spacieux', 'rare'] as $superlatif) {
            $this->assertStringNotContainsStringIgnoringCase($superlatif, $texte);
        }
        $this->assertStringContainsString('moins d\'un an', $texte);
    }

    private function texte(array $bien = [], array $caracteristiques = [], array $localisation = []): string
    {
        return app(GenerateurModele::class)->generer($this->creerBien($bien, $caracteristiques, $localisation));
    }
}
