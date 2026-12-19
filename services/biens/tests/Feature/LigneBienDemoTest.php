<?php

namespace Tests\Feature;

use Database\Seeders\LigneBienDemo;
use RuntimeException;
use Tests\TestCase;

/**
 * Rôle : vérifie la conversion d'une ligne du CSV de démonstration (cellule vide → null, 0/1 → booléens…).
 * Tickets Jira : IMMO-15, IMMO-23
 */
class LigneBienDemoTest extends TestCase
{
    public function test_une_cellule_vide_devient_null_et_jamais_zero(): void
    {
        $caracteristiques = $this->ligne(['nb_chambres' => '', 'nb_salles_bain' => '', 'ascenseur' => '', 'etage' => ''])->caracteristiques();

        $this->assertNull($caracteristiques['nb_chambres']);
        $this->assertNull($caracteristiques['nb_salles_bain']);
        $this->assertNull($caracteristiques['ascenseur']);
        $this->assertNull($caracteristiques['etage']);
    }

    public function test_les_0_et_1_deviennent_des_booleens(): void
    {
        $caracteristiques = $this->ligne(['parking' => '1', 'piscine' => '0'])->caracteristiques();

        $this->assertTrue($caracteristiques['parking']);
        $this->assertFalse($caracteristiques['piscine']);
    }

    public function test_location_devient_location_longue_et_l_etat_est_converti(): void
    {
        $ligne = $this->ligne(['transaction' => 'location', 'periodicite' => 'mois', 'etat' => 'À rénover']);

        $this->assertSame('location_longue', $ligne->bien()['transaction']);
        $this->assertSame('a_renover', $ligne->caracteristiques()['etat']);
    }

    public function test_une_periodicite_incoherente_arrete_l_import_avec_le_numero_de_ligne(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ligne 42');

        $this->ligne(['transaction' => 'location_courte', 'periodicite' => 'mois'])->bien();
    }

    public function test_un_equipement_ni_0_ni_1_arrete_l_import(): void
    {
        $this->expectException(RuntimeException::class);

        $this->ligne(['ascenseur' => 'oui'])->caracteristiques();
    }

    /** Une ligne de vente complète, modifiée par $cellules. */
    private function ligne(array $cellules): LigneBienDemo
    {
        $valeurs = array_fill_keys(LigneBienDemo::COLONNES, '');
        $valeurs = array_merge($valeurs, [
            'reference' => 'BIEN-0042', 'source' => 'mubawab', 'id_source' => 'mubawab#1', 'type_bien' => 'appartement',
            'transaction' => 'vente', 'titre' => 'Appartement à Maârif', 'mode_description' => 'auto',
            'statut_description' => 'a_generer', 'prix' => '1500000', 'surface' => '90', 'ville' => 'Casablanca',
            'latitude' => '33.587', 'longitude' => '-7.633',
        ], $cellules);

        return new LigneBienDemo($valeurs, 42);
    }
}
