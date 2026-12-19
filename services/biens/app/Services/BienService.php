<?php

namespace App\Services;

use App\Auth\UtilisateurJwt;
use App\Events\BienCree;
use App\Events\BienModifie;
use App\Events\BienSupprime;
use App\Models\Bien;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Rôle : crée, modifie et supprime une annonce avec ses caractéristiques et sa localisation.
 * Tickets Jira : IMMO-16, IMMO-19 (fichiers des médias effacés avec le bien), IMMO-15 (référence et origine)
 *
 * Chaque écriture se fait dans une transaction : un bien n'existe jamais sans ses caractéristiques.
 * Les événements partent après le commit, pour ne jamais annoncer un bien qui n'a pas été enregistré.
 * Un bien saisi par l'agence reçoit la source « agence » et une référence AG-00042 (42 = son id).
 */
class BienService
{
    private const RELATIONS = ['caracteristiques', 'localisation'];

    public function __construct(private readonly MediaService $medias) {}

    public function creer(UtilisateurJwt $auteur, array $donnees): Bien
    {
        $bien = DB::transaction(function () use ($auteur, $donnees) {
            $bien = new Bien(Arr::except($donnees, self::RELATIONS) + $this->etatDescription($donnees['description'] ?? null));
            $bien->source = Bien::SOURCE_AGENCE;
            // Le propriétaire vient du jeton, jamais du corps de la requête.
            $bien->agence_id = $auteur->agenceId;
            $bien->agent_id = $auteur->role === 'agent' ? $auteur->id : null;
            $bien->save();
            // La référence reprend l'id, connu seulement après l'enregistrement.
            $bien->reference = sprintf('AG-%05d', $bien->id);
            $bien->save();

            $bien->caracteristique()->create($donnees['caracteristiques']);
            $bien->localisation()->create($donnees['localisation']);

            return $bien;
        });

        BienCree::dispatch($bien->id, $bien->agence_id);

        // refresh : relit les valeurs par défaut posées par MySQL (statut = brouillon) au lieu de renvoyer null.
        return $bien->refresh()->load(['caracteristique', 'localisation']);
    }

    public function modifier(Bien $bien, array $donnees): Bien
    {
        DB::transaction(function () use ($bien, $donnees) {
            $bien->fill(Arr::except($donnees, self::RELATIONS));
            if (array_key_exists('description', $donnees)) {
                $bien->fill($this->etatDescription($donnees['description']));
            }
            $bien->save();

            if (isset($donnees['caracteristiques'])) {
                $bien->caracteristique()->updateOrCreate([], $donnees['caracteristiques']);
            }

            if (isset($donnees['localisation'])) {
                $bien->localisation()->updateOrCreate([], $donnees['localisation']);
            }
        });

        BienModifie::dispatch($bien->id, $bien->agence_id);

        return $bien->refresh()->load(['caracteristique', 'localisation']);
    }

    /** Description écrite par l'agence : manuelle et rédigée ; absente : à générer (IMMO-21). */
    private function etatDescription(?string $description): array
    {
        return filled($description)
            ? ['mode_description' => 'manuel', 'statut_description' => 'redigee']
            : ['mode_description' => 'auto', 'statut_description' => 'a_generer'];
    }

    public function supprimer(Bien $bien): void
    {
        $bienId = $bien->id;
        $agenceId = $bien->agence_id;

        // Caractéristiques, localisation, médias et modèles 3D sont supprimés par la base (ON DELETE CASCADE).
        $bien->delete();

        // La base ne connaît que les lignes : les fichiers des photos et plans sont effacés ici.
        $this->medias->supprimerTousLesFichiers($bienId);

        BienSupprime::dispatch($bienId, $agenceId);
    }
}
