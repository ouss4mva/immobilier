<?php

namespace Tests\Concerns;

use App\Jobs\GenererDescriptionBien;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/**
 * Rôle : outils des tests de la description automatique : fausse API Gemini (Http::fake), aucun appel réel.
 * Ticket Jira : IMMO-21
 *
 * Les réponses simulées reprennent la forme d'une vraie réponse de Gemini (tests/Fixtures/gemini-interaction.json).
 */
trait SimuleGemini
{
    protected const CLE_DE_TEST = 'cle-de-test-ne-doit-jamais-sortir';

    // 73 mots : entre 60 et 120, comme exigé d'un texte de l'IA.
    protected const TEXTE_VALIDE = 'Cet appartement de 85 m² est situé à Casablanca, dans un immeuble avec ascenseur. Il comprend deux '
        .'chambres, une salle de bain, un séjour et une cuisine. Le logement est proposé à la location longue durée et se '
        .'trouve au troisième étage. Il est en bon état et convient à une famille ou à un couple. Le bien dispose également '
        .'d’une terrasse et d’une place de parking, mentionnées dans les caractéristiques de l’annonce.';

    /** Gemini est le générateur choisi, avec la clé donnée (null = clé absente). */
    protected function avecGemini(?string $cle = self::CLE_DE_TEST): void
    {
        config(['description.fournisseur' => 'gemini', 'description.gemini.cle' => $cle]);
    }

    /** Gemini répond par ce texte (code 200). */
    protected function geminiRepond(string $texte = self::TEXTE_VALIDE): void
    {
        $this->avecGemini();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->reponseGemini($texte))]);
    }

    /** Gemini répond par une erreur HTTP. */
    protected function geminiEnErreur(int $code, array $entetes = []): void
    {
        $this->avecGemini();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['code' => $code]], $code, $entetes)]);
    }

    /** La vraie réponse de Gemini (fixture), avec notre texte à la place du sien. */
    protected function reponseGemini(string $texte): array
    {
        $reponse = $this->fixtureGemini();
        foreach ($reponse['steps'] as $i => $etape) {
            foreach ($etape['content'] ?? [] as $j => $morceau) {
                if ($etape['type'] === 'model_output' && $morceau['type'] === 'text') {
                    $reponse['steps'][$i]['content'][$j]['text'] = $texte;
                    $texte = '';
                }
            }
        }

        return $reponse;
    }

    protected function fixtureGemini(): array
    {
        return json_decode(file_get_contents(base_path('tests/Fixtures/gemini-interaction.json')), true);
    }

    /** Le job de description s'exécute vraiment (file synchrone) ; les autres jobs restent simulés. */
    protected function executerLesJobsDeDescription(): void
    {
        Queue::fake()->except([GenererDescriptionBien::class]);
    }

    /** Corps de l'unique requête envoyée à Gemini. */
    protected function requeteEnvoyee(): array
    {
        $requetes = Http::recorded();
        $this->assertCount(1, $requetes, 'Une seule requête doit partir vers Gemini.');

        return $requetes[0][0]->data();
    }
}
