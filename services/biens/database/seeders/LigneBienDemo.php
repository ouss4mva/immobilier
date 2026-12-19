<?php

namespace Database\Seeders;

use App\Models\Bien;
use App\Models\Caracteristique;
use RuntimeException;

/**
 * Rôle : convertit une ligne du CSV biens_demo_maroc.csv en lignes des tables biens, caracteristiques et localisations.
 * Ticket Jira : IMMO-15
 *
 * Une cellule vide devient null, jamais 0. Une valeur inattendue arrête l'import avec le numéro de la ligne,
 * au lieu d'être devinée. Colonnes ignorées : voir database/data/LISEZMOI.md.
 */
final class LigneBienDemo
{
    /** En-têtes attendus, dans l'ordre du fichier. */
    public const COLONNES = [
        'reference', 'source', 'id_source', 'type_bien', 'transaction', 'titre', 'description', 'mode_description',
        'statut_description', 'prix', 'periodicite', 'prix_vente_origine', 'caution', 'surface', 'nb_pieces',
        'nb_chambres', 'nb_salles_bain', 'nb_voyageurs_max', 'etage', 'nb_etages', 'ascenseur', 'terrasse', 'parking',
        'jardin', 'piscine', 'etat', 'anciennete', 'annee_construction', 'ville', 'quartier', 'latitude', 'longitude',
        'precision_geo', 'zone_terrain', 'titre_foncier', 'viabilise', 'distance_centre_km', 'rattachement',
    ];

    /** Transaction du CSV → transaction de la table, et périodicité attendue dans le CSV pour chacune. */
    private const TRANSACTIONS = ['vente' => 'vente', 'location' => 'location_longue', 'location_courte' => 'location_courte'];

    private const PERIODICITES = ['vente' => null, 'location' => 'mois', 'location_courte' => 'nuit'];

    private const ETATS = ['Nouveau' => 'neuf', 'Bon état' => 'bon_etat', 'À rénover' => 'a_renover'];

    /** @param  array<string, string>  $cellules  cellules de la ligne, indexées par en-tête */
    public function __construct(private readonly array $cellules, private readonly int $numero) {}

    public function reference(): string
    {
        return $this->texte('reference') ?? $this->erreur('référence vide');
    }

    /** Colonnes de la table biens (sans agence_id, statut ni dates, posés par le seeder). */
    public function bien(): array
    {
        $transaction = $this->choix('transaction', array_keys(self::TRANSACTIONS));
        if ($this->texte('periodicite') !== self::PERIODICITES[$transaction]) {
            $this->erreur("périodicité « {$this->texte('periodicite')} » incohérente avec la transaction {$transaction}");
        }

        return [
            'reference' => $this->reference(),
            'source' => $this->texte('source'),
            'id_source' => $this->texte('id_source'),
            'titre' => $this->texte('titre') ?? $this->erreur('titre vide'),
            'description' => $this->texte('description'),
            'mode_description' => $this->choix('mode_description', ['manuel', 'auto']),
            'statut_description' => $this->choix('statut_description', ['redigee', 'a_generer']),
            'type_bien' => $this->choix('type_bien', Bien::TYPES),
            'transaction' => self::TRANSACTIONS[$transaction],
            'prix' => $this->nombre('prix') ?? $this->erreur('prix vide'),
        ];
    }

    /** Colonnes de la table caracteristiques (sans bien_id). */
    public function caracteristiques(): array
    {
        $etat = $this->texte('etat');

        return [
            'surface' => $this->nombre('surface') ?? $this->erreur('surface vide'),
            'nb_chambres' => $this->nombre('nb_chambres'),
            'nb_salles_bain' => $this->nombre('nb_salles_bain'),
            'nb_voyageurs_max' => $this->nombre('nb_voyageurs_max'),
            'etage' => $this->nombre('etage'),
            'anciennete' => $this->texte('anciennete') === null ? null : $this->choix('anciennete', Caracteristique::ANCIENNETES),
            'annee_construction' => $this->nombre('annee_construction'),
            'etat' => $etat === null ? null : (self::ETATS[$etat] ?? $this->erreur("état inconnu « {$etat} »")),
            'ascenseur' => $this->booleen('ascenseur'),
            'parking' => $this->booleen('parking'),
            'piscine' => $this->booleen('piscine'),
            'jardin' => $this->booleen('jardin'),
            'terrasse' => $this->booleen('terrasse'),
        ];
    }

    /** Colonnes de la table localisations (sans bien_id) : coordonnées du CSV telles quelles. */
    public function localisation(): array
    {
        return [
            'ville' => $this->texte('ville') ?? $this->erreur('ville vide'),
            'quartier' => $this->texte('quartier'),
            'latitude' => $this->nombre('latitude') ?? $this->erreur('latitude vide'),
            'longitude' => $this->nombre('longitude') ?? $this->erreur('longitude vide'),
        ];
    }

    /** Texte de la cellule, ou null si elle est vide. */
    private function texte(string $colonne): ?string
    {
        $valeur = trim($this->cellules[$colonne]);

        return $valeur === '' ? null : $valeur;
    }

    /** Nombre de la cellule (gardé en texte, comme MySQL le reçoit), ou null si elle est vide. */
    private function nombre(string $colonne): ?string
    {
        $valeur = $this->texte($colonne);
        if ($valeur !== null && ! is_numeric($valeur)) {
            $this->erreur("{$colonne} n'est pas un nombre : « {$valeur} »");
        }

        return $valeur;
    }

    /** 1 → vrai, 0 → faux, vide → null (l'annonce n'en dit rien). */
    private function booleen(string $colonne): ?bool
    {
        return match ($this->texte($colonne)) {
            null => null,
            '1' => true,
            '0' => false,
            default => $this->erreur("{$colonne} doit valoir 0, 1 ou rester vide"),
        };
    }

    /** Valeur de la cellule, qui doit faire partie de la liste. */
    private function choix(string $colonne, array $valeurs): string
    {
        $valeur = $this->texte($colonne);
        if (! in_array($valeur, $valeurs, true)) {
            $this->erreur("{$colonne} inattendu : « {$valeur} »");
        }

        return $valeur;
    }

    private function erreur(string $message): never
    {
        throw new RuntimeException("biens_demo_maroc.csv, ligne {$this->numero} : {$message}.");
    }
}
