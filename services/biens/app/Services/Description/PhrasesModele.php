<?php

namespace App\Services\Description;

use App\Models\Bien;
use App\Models\Caracteristique;

/**
 * Rôle : les phrases du modèle de description ; chacune renvoie null si ses caractéristiques sont inconnues.
 * Ticket Jira : IMMO-21
 */
class PhrasesModele
{
    private const TRANSACTIONS = ['vente' => 'à vendre', 'location_longue' => 'à louer', 'location_courte' => 'à louer à la nuit'];

    private const PROPOSE = ['vente' => 'à la vente', 'location_longue' => 'à la location', 'location_courte' => 'en location à la nuit'];

    // État => [dans une phrase, dans un libellé].
    private const ETATS = ['neuf' => ['neuf', 'neuf'], 'bon_etat' => ['en bon état', 'bon état'], 'a_renover' => ['à rénover', 'à rénover']];

    // Équipement => [article, nom], dans l'ordre de la phrase.
    private const EQUIPEMENTS = [
        'ascenseur' => ['un', 'ascenseur'], 'terrasse' => ['une', 'terrasse'], 'parking' => ['un', 'parking'],
        'jardin' => ['un', 'jardin'], 'piscine' => ['une', 'piscine'],
    ];

    private Bien $bien;

    private ?Caracteristique $c;

    /** Choisit le bien à décrire. */
    public function pour(Bien $bien): void
    {
        $this->bien = $bien;
        $this->c = $bien->caracteristique;
    }

    /** Type et transaction, avec le nombre de voyageurs pour la location à la nuit. */
    public function presentation(): string
    {
        $type = str_replace('_', ' ', $this->bien->type_bien);
        $voyageurs = $this->bien->transaction === 'location_courte' && $this->c?->nb_voyageurs_max
            ? ', pour '.FormatFrancais::nombre($this->c->nb_voyageurs_max, 'voyageur').' au maximum' : '';

        return $this->choisir(1, [
            ucfirst($type).' '.self::TRANSACTIONS[$this->bien->transaction].$voyageurs.'.',
            "Ce bien de type {$type} est proposé ".self::PROPOSE[$this->bien->transaction].$voyageurs.'.',
            'Annonce : '.$type.' '.self::TRANSACTIONS[$this->bien->transaction].$voyageurs.'.',
        ]);
    }

    /** Ville, et quartier s'il est connu. */
    public function localisation(): ?string
    {
        $ville = $this->bien->localisation?->ville;
        $quartier = $this->bien->localisation?->quartier;
        if (blank($ville)) {
            return null;
        }

        return filled($quartier)
            ? $this->choisir(2, ["Il se trouve à {$ville}, dans le quartier {$quartier}.",
                "Le bien est situé dans le quartier {$quartier}, à {$ville}.", "Localisation : {$quartier}, {$ville}."])
            : $this->choisir(2, ["Il se trouve à {$ville}.", "Le bien est situé à {$ville}.", "Localisation : {$ville}."]);
    }

    /** Surface, chambres, salles de bain et étage connus. */
    public function surfaceEtPieces(): ?string
    {
        $elements = array_filter([
            $this->c?->surface !== null ? 'une surface de '.FormatFrancais::surface($this->c->surface) : null,
            $this->c?->nb_chambres ? FormatFrancais::nombre($this->c->nb_chambres, 'chambre') : null,
            $this->c?->nb_salles_bain ? FormatFrancais::nombre($this->c->nb_salles_bain, 'salle', 'salles').' de bain' : null,
        ]);
        $etage = $this->c?->etage !== null && $this->c->etage >= 0 ? FormatFrancais::etage($this->c->etage) : null;
        if ($elements === [] && $etage === null) {
            return null;
        }

        $debut = $this->choisir(3, ['Il offre ', 'On y trouve ', 'Il présente ']);
        $liste = $elements === [] ? '' : $debut.FormatFrancais::enumerer($elements);

        return $liste === '' ? "Il est situé {$etage}." : $liste.($etage ? ", {$etage}" : '').'.';
    }

    /** Surface d'un terrain. */
    public function surfaceDuTerrain(): ?string
    {
        if ($this->c?->surface === null) {
            return null;
        }
        $surface = FormatFrancais::surface($this->c->surface);

        return $this->choisir(3, ["Il s’étend sur {$surface}.", "Surface du terrain : {$surface}.", "Le terrain mesure {$surface}."]);
    }

    /** Équipements présents seulement (une valeur fausse ou inconnue n'est pas citée). */
    public function equipements(): ?string
    {
        $presents = array_filter(self::EQUIPEMENTS, fn ($_, string $champ) => $this->c?->{$champ} === true, ARRAY_FILTER_USE_BOTH);
        if ($presents === []) {
            return null;
        }

        return $this->choisir(4, [
            'Il dispose '.FormatFrancais::enumerer(array_map(fn ($e) => 'd’'.$e[0].' '.$e[1], $presents)).'.',
            'Équipements : '.FormatFrancais::enumerer(array_column($presents, 1)).'.',
            'Il comprend '.FormatFrancais::enumerer(array_map(fn ($e) => $e[0].' '.$e[1], $presents)).'.',
        ]);
    }

    /** État du bien et ancienneté du bâtiment. */
    public function etatEtAnciennete(): ?string
    {
        [$etat, $libelle] = self::ETATS[$this->c?->etat] ?? [null, null];
        $age = filled($this->c?->anciennete) ? mb_strtolower(str_replace('-', ' à ', $this->c->anciennete)) : null;

        return match (true) {
            $etat !== null && $age !== null => $this->choisir(5, ["Il est {$etat}, dans un bâtiment de {$age}.",
                "État : {$libelle} ; ancienneté du bâtiment : {$age}."]),
            $etat !== null => $this->choisir(5, ["Il est {$etat}.", "État : {$libelle}."]),
            $age !== null => $this->choisir(5, ["Le bâtiment a {$age}.", "Ancienneté du bâtiment : {$age}."]),
            default => null,
        };
    }

    /** Formulation choisie d'après l'identifiant du bien ; le rang décale le choix d'une phrase à l'autre. */
    private function choisir(int $rang, array $variantes): string
    {
        return $variantes[((int) $this->bien->id + $rang) % count($variantes)];
    }
}
