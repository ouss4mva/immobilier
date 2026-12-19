<?php

namespace Tests\Feature;

use App\Exceptions\DescriptionImpossible;
use App\Services\Description\NettoyageDescription;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Rôle : teste le nettoyage du texte de l'IA : texte accepté entre 60 et 120 mots, et chaque raison de refus.
 * Tickets Jira : IMMO-23, IMMO-21
 */
class NettoyageDescriptionTest extends TestCase
{
    #[DataProvider('textesRefuses')]
    public function test_un_texte_inacceptable_est_refuse_avec_sa_raison(string $texte, string $raison): void
    {
        $this->expectException(DescriptionImpossible::class);
        $this->expectExceptionMessage($raison);

        app(NettoyageDescription::class)->nettoyer($texte);
    }

    public static function textesRefuses(): array
    {
        return [
            'vide' => ['  <p> </p>  ', 'texte vide'],
            'trop de caractères' => [str_repeat('Appartement lumineux. ', 60), 'texte de plus de 1200 caractères'],
            'trop court' => [self::mots(59), 'texte de moins de 60 mots (59)'],
            'trop de mots' => [self::mots(121), 'texte de plus de 120 mots (121)'],
            'avec un lien' => [self::mots(60).' Visite virtuelle sur https://exemple.ma/visite.', 'texte contenant un lien'],
            'avec un email' => [self::mots(60).' Écrivez à contact@agence.ma.', 'texte contenant un « @ »'],
            'avec un numéro' => [self::mots(60).' Appelez le 06 12 34 56 78.', 'texte contenant un numéro de téléphone'],
        ];
    }

    public function test_60_et_120_mots_sont_acceptes_et_le_html_est_retire(): void
    {
        $nettoyage = app(NettoyageDescription::class);

        $this->assertSame(self::mots(60), $nettoyage->nettoyer('<p>'.str_replace(' ', "  \n ", self::mots(60)).'</p>'));
        $this->assertSame(self::mots(120), $nettoyage->nettoyer(self::mots(120)));
    }

    public function test_les_mots_composes_et_les_nombres_comptent_pour_un_mot(): void
    {
        $this->assertSame(7, app(NettoyageDescription::class)->compterMots('D’une surface de 85 m², au rez-de-chaussée.'));
    }

    public function test_les_nombres_ordinaires_ne_sont_pas_pris_pour_un_telephone(): void
    {
        $texte = self::mots(50).' Villa de 250 m² sur un terrain de 1200 m², 4 chambres, construite en 2015.';

        $this->assertSame($texte, app(NettoyageDescription::class)->nettoyer($texte));
    }

    /** Un texte de n mots. */
    private static function mots(int $n): string
    {
        return implode(' ', array_fill(0, $n, 'mot'));
    }
}
