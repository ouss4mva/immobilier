<?php

namespace App\Services\Description;

use App\Exceptions\DescriptionImpossible;
use App\Exceptions\IaSurchargee;
use App\Models\Bien;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Rôle : fait rédiger la description par Gemini (API Interactions, niveau gratuit).
 * Ticket Jira : IMMO-21
 *
 * Erreurs : clé absente, demande refusée (4xx) ou texte refusé → DescriptionImpossible (inutile de réessayer) ;
 * 429 → IaSurchargee (réessayer plus tard) ; 500 ou délai dépassé → exception de Laravel (nouvel essai).
 */
class GenerateurGemini implements DescriptionGenerator
{
    public const NOM = 'gemini';

    public const CONSIGNE = 'Tu rédiges la description d’une annonce immobilière, en français. '
        .'Écris un seul paragraphe de 60 à 120 mots, au ton neutre et professionnel ; s’il y a peu de caractéristiques, '
        .'reste près de 60 mots plutôt que de répéter ou de combler. '
        .'Utilise uniquement les caractéristiques données, sans rien inventer : pas de prix, pas de proximité '
        .'(commerces, écoles, transports, mer), pas de rénovation et pas de vue s’ils ne sont pas indiqués. '
        .'N’ajoute aucune appréciation ni aucun commentaire absent des caractéristiques : rien sur le quartier ou '
        .'le secteur (résidentiel, calme, recherché), rien sur la luminosité, l’espace ou les volumes, aucun potentiel, '
        .'aucune opportunité, aucun projet possible, aucun public visé. Ne répète pas une caractéristique. '
        .'N’écris ni numéro de téléphone, ni adresse email, ni lien, et ne termine pas par une invitation à contacter '
        .'l’agence ou à visiter. Réponds seulement par la description, sans titre.';

    public function __construct(
        private readonly CaracteristiquesConnues $caracteristiques,
        private readonly NettoyageDescription $nettoyage,
    ) {}

    public function generer(Bien $bien): string
    {
        $reponse = $this->appeler("Caractéristiques du bien :\n".$this->caracteristiques->texte($bien));

        return $this->nettoyage->nettoyer($this->extraireTexte($reponse->json() ?? []));
    }

    /** POST /v1beta/interactions ; la clé part dans l'en-tête x-goog-api-key. Pas de temperature (ignorée). */
    private function appeler(string $entree): Response
    {
        $cle = config('description.gemini.cle');
        if (blank($cle)) {
            throw new DescriptionImpossible('clé API Gemini absente (GEMINI_API_KEY vide)');
        }

        $reponse = Http::withHeaders(['x-goog-api-key' => $cle])
            ->acceptJson()
            ->timeout(config('description.delai'))
            ->post(config('description.gemini.url'), [
                'model' => config('description.gemini.modele'),
                'system_instruction' => self::CONSIGNE,
                'input' => $entree,
                'generation_config' => ['max_output_tokens' => config('description.gemini.max_output_tokens')],
                'store' => false,
            ]);

        $this->verifierStatut($reponse);

        return $reponse;
    }

    /** 429 : attendre ; autre erreur 4xx (clé, quota, demande) : inutile de réessayer ; 5xx : nouvel essai. */
    private function verifierStatut(Response $reponse): void
    {
        if ($reponse->status() === 429) {
            throw new IaSurchargee(max(1, (int) ($reponse->header('Retry-After') ?: 30)));
        }

        if ($reponse->clientError()) {
            throw new DescriptionImpossible("Gemini refuse la demande (erreur {$reponse->status()})");
        }

        $reponse->throw();
    }

    /**
     * Le texte est dans les étapes « model_output » : steps[].content[] de type « text » (les étapes « thought »
     * n'ont pas de texte). Une réponse non terminée (status « incomplete » : texte coupé) est refusée.
     */
    public function extraireTexte(array $json): string
    {
        if (($json['status'] ?? null) !== 'completed') {
            throw new DescriptionImpossible('réponse non terminée (status '.($json['status'] ?? 'absent').')');
        }

        $textes = collect($json['steps'] ?? [])
            ->where('type', 'model_output')
            ->flatMap(fn (array $etape) => $etape['content'] ?? [])
            ->where('type', 'text')
            ->pluck('text');

        return trim($textes->implode(' '));
    }
}
