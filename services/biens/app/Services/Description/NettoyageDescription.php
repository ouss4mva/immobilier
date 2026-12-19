<?php

namespace App\Services\Description;

use App\Exceptions\DescriptionImpossible;

/**
 * Rôle : nettoie le texte rédigé par l'IA et refuse ce qui ne peut pas être publié.
 * Ticket Jira : IMMO-21
 *
 * Texte refusé (le job utilise alors le modèle de phrases) : vide, plus de 1 200 caractères, lien, « @ »,
 * numéro de téléphone, moins de 60 mots ou plus de 120 mots.
 */
class NettoyageDescription
{
    public const LONGUEUR_MAX = 1200;

    public const MOTS_MIN = 60;

    public const MOTS_MAX = 120;

    /** Retire le HTML et les espaces en trop, puis vérifie le texte ; renvoie le texte prêt à publier. */
    public function nettoyer(string $texte): string
    {
        $texte = html_entity_decode(strip_tags($texte), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texte = trim(preg_replace('/\s+/u', ' ', $texte));

        $raison = $this->raisonDuRefus($texte);
        if ($raison !== null) {
            throw new DescriptionImpossible("réponse refusée : {$raison}");
        }

        return $texte;
    }

    /** La raison du refus, ou null si le texte peut être publié. */
    private function raisonDuRefus(string $texte): ?string
    {
        $mots = $this->compterMots($texte);

        return match (true) {
            $texte === '' => 'texte vide',
            mb_strlen($texte) > self::LONGUEUR_MAX => 'texte de plus de '.self::LONGUEUR_MAX.' caractères',
            str_contains(mb_strtolower($texte), 'http') => 'texte contenant un lien',
            str_contains($texte, '@') => 'texte contenant un « @ »',
            preg_match('/(?:\+|\b)\d(?:[\s.\-]?\d){7,}/', $texte) === 1 => 'texte contenant un numéro de téléphone',
            $mots < self::MOTS_MIN => 'texte de moins de '.self::MOTS_MIN." mots ({$mots})",
            $mots > self::MOTS_MAX => 'texte de plus de '.self::MOTS_MAX." mots ({$mots})",
            default => null,
        };
    }

    /** Nombre de mots : « d’une », « rez-de-chaussée » et « 85 » comptent chacun pour un mot. */
    public function compterMots(string $texte): int
    {
        return preg_match_all("/[\p{L}\p{N}]+(?:['’\-][\p{L}\p{N}]+)*/u", $texte);
    }
}
