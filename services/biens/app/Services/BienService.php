<?php

namespace App\Services;

use App\Auth\UtilisateurJwt;
use App\Events\BienCree;
use App\Events\BienModifie;
use App\Events\BienSupprime;
use App\Jobs\GenererDescriptionBien;
use App\Models\Bien;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Rôle : crée, modifie et supprime une annonce avec ses caractéristiques et sa localisation.
 * Tickets Jira : IMMO-16, IMMO-19 (fichiers des médias effacés avec le bien), IMMO-15 (référence et origine),
 * IMMO-21 (description automatique : le job GenererDescriptionBien part après l'enregistrement)
 *
 * Chaque écriture se fait dans une transaction : un bien n'existe jamais sans ses caractéristiques.
 * Les événements partent après le commit, pour ne jamais annoncer un bien qui n'a pas été enregistré.
 * Un bien saisi par l'agence reçoit la source « agence » et une référence AG-00042 (42 = son id).
 */
class BienService
{
    // Champs non copiés tels quels dans le bien : relations enregistrées à part, et agent_id décidé par agentResponsable().
    private const CHAMPS_A_PART = ['caracteristiques', 'localisation', 'agent_id'];

    public function __construct(private readonly MediaService $medias) {}

    public function creer(UtilisateurJwt $auteur, array $donnees): Bien
    {
        $bien = DB::transaction(function () use ($auteur, $donnees) {
            $bien = new Bien(array_merge(Arr::except($donnees, self::CHAMPS_A_PART), $this->etatDescription($donnees)));
            $bien->source = Bien::SOURCE_AGENCE;
            $bien->agent_id = $this->agentResponsable($auteur, isset($donnees['agent_id']) ? (int) $donnees['agent_id'] : null);
            $bien->save();
            // La référence reprend l'id, connu seulement après l'enregistrement.
            $bien->reference = sprintf('AG-%05d', $bien->id);
            $bien->save();

            $bien->caracteristique()->create($donnees['caracteristiques']);
            $bien->localisation()->create($donnees['localisation']);

            return $bien;
        });

        BienCree::dispatch($bien->id, $bien->agent_id);
        $this->lancerLaGenerationSiBesoin($bien);

        // refresh : relit les valeurs par défaut posées par MySQL (statut = brouillon) au lieu de renvoyer null.
        return $bien->refresh()->load(['caracteristique', 'localisation']);
    }

    public function modifier(Bien $bien, array $donnees): Bien
    {
        DB::transaction(function () use ($bien, $donnees) {
            $bien->fill(Arr::except($donnees, self::CHAMPS_A_PART));
            if (array_key_exists('description', $donnees) || array_key_exists('mode_description', $donnees)) {
                $bien->fill($this->etatDescription($donnees));
            }
            $bien->save();

            if (isset($donnees['caracteristiques'])) {
                $bien->caracteristique()->updateOrCreate([], $donnees['caracteristiques']);
            }

            if (isset($donnees['localisation'])) {
                $bien->localisation()->updateOrCreate([], $donnees['localisation']);
            }
        });

        BienModifie::dispatch($bien->id, $bien->agent_id);
        if ($bien->wasChanged('statut_description') || $bien->wasChanged('mode_description')) {
            $this->lancerLaGenerationSiBesoin($bien);
        }

        return $bien->refresh()->load(['caracteristique', 'localisation']);
    }

    /** L'agent connecté est responsable du bien ; seul l'admin d'agence peut en désigner un autre. */
    private function agentResponsable(UtilisateurJwt $auteur, ?int $agentChoisi): int
    {
        return $auteur->estAdminDAgence() && $agentChoisi !== null ? $agentChoisi : $auteur->id;
    }

    /** Repasse la description en « à générer » et relance la génération (route POST …/description/generer). */
    public function relancerDescription(Bien $bien): Bien
    {
        $bien->update(['mode_description' => 'auto', 'statut_description' => 'a_generer']);
        $this->lancerLaGenerationSiBesoin($bien);

        return $bien->refresh()->load(['caracteristique', 'localisation']);
    }

    /**
     * Mode de description (IMMO-21) : « manuel » = texte de l'agence, rédigé (sans description envoyée, le texte
     * actuel est gardé pour que l'agent le retouche) ; « auto » = texte vidé, à générer.
     * Sans mode envoyé : manuel si une description est écrite, sinon auto.
     */
    private function etatDescription(array $donnees): array
    {
        $mode = $donnees['mode_description'] ?? (filled($donnees['description'] ?? null) ? 'manuel' : 'auto');

        return $mode === 'manuel'
            ? ['mode_description' => 'manuel', 'statut_description' => 'redigee', 'generateur_description' => null]
            : ['mode_description' => 'auto', 'statut_description' => 'a_generer', 'generateur_description' => null, 'description' => null];
    }

    /** Le job part après le commit : il trouve toujours le bien et ses caractéristiques en base. */
    private function lancerLaGenerationSiBesoin(Bien $bien): void
    {
        if ($bien->mode_description === 'auto' && $bien->statut_description === 'a_generer') {
            GenererDescriptionBien::dispatch($bien->id);
        }
    }

    public function supprimer(Bien $bien): void
    {
        $bienId = $bien->id;
        $agentId = $bien->agent_id;

        // Caractéristiques, localisation et photos sont supprimées par la base (ON DELETE CASCADE).
        $bien->delete();

        // La base ne connaît que les lignes : les fichiers des photos sont effacés ici.
        $this->medias->supprimerTousLesFichiers($bienId);

        BienSupprime::dispatch($bienId, $agentId);
    }
}
