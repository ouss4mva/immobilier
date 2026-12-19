<?php

namespace App\Services\Description;

/**
 * Rôle : petites mises en forme en français pour le modèle de description (surface, étage, pluriels, listes).
 * Ticket Jira : IMMO-21
 */
class FormatFrancais
{
    /** « 85,5 m² », « 3 251 m² » : virgule décimale, espace entre les milliers, sans zéros inutiles. */
    public static function surface(string|float $surface): string
    {
        return rtrim(rtrim(number_format((float) $surface, 2, ',', ' '), '0'), ',').' m²';
    }

    /** « 1 chambre », « 2 chambres » (ou le pluriel donné). */
    public static function nombre(int $n, string $singulier, ?string $pluriel = null): string
    {
        return $n.' '.($n > 1 ? ($pluriel ?? $singulier.'s') : $singulier);
    }

    /** « au rez-de-chaussée », « au 1er étage », « au 3e étage ». */
    public static function etage(int $etage): string
    {
        return match ($etage) {
            0 => 'au rez-de-chaussée',
            1 => 'au 1er étage',
            default => "au {$etage}e étage",
        };
    }

    /** « a », « a et b », « a, b et c ». */
    public static function enumerer(array $elements): string
    {
        $elements = array_values($elements);
        $dernier = array_pop($elements);

        return $elements === [] ? $dernier : implode(', ', $elements).' et '.$dernier;
    }
}
