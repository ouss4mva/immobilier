<?php

namespace App\Services\Description;

use App\Models\Bien;

/**
 * Rôle : rédige la description sans réseau, en assemblant 3 à 5 phrases à partir des caractéristiques connues.
 * Ticket Jira : IMMO-21
 *
 * Déterministe : même bien = même texte. Plusieurs formulations par phrase, choisies d'après l'identifiant
 * du bien pour varier les annonces. Une caractéristique inconnue ne produit aucune phrase ; jamais de
 * superlatif ni d'information inventée. Sert aussi de secours quand Gemini échoue.
 */
class GenerateurModele implements DescriptionGenerator
{
    public const NOM = 'modele';

    public function __construct(private readonly PhrasesModele $phrases) {}

    public function generer(Bien $bien): string
    {
        $bien->loadMissing(['caracteristique', 'localisation']);
        $this->phrases->pour($bien);

        $phrases = $bien->type_bien === 'terrain'
            ? [$this->phrases->presentation(), $this->phrases->localisation(), $this->phrases->surfaceDuTerrain()]
            : [
                $this->phrases->presentation(),
                $this->phrases->localisation(),
                $this->phrases->surfaceEtPieces(),
                $this->phrases->equipements(),
                $this->phrases->etatEtAnciennete(),
            ];

        return implode(' ', array_filter($phrases));
    }
}
