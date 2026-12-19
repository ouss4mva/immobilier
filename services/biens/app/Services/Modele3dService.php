<?php

namespace App\Services;

use App\Models\Bien;
use App\Models\Modele3d;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Rôle : enregistre, publie, dépublie et supprime les modèles 3D d'une annonce.
 * Ticket Jira : IMMO-20
 *
 * Un modèle envoyé attend sa publication (statut a_valider) : seule l'agence le voit.
 * Pour un même bien, un seul modèle publié par type (intérieur, extérieur).
 */
class Modele3dService
{
    /** Les modèles d'un bien : tous pour l'agence, seulement les publiés pour les visiteurs et les clients. */
    public function lister(Bien $bien, bool $voirTout): Collection
    {
        return $bien->modeles3d()
            ->when(! $voirTout, fn ($requete) => $requete->where('statut', 'publie'))
            ->orderBy('type')
            ->orderByDesc('id')
            ->get();
    }

    /** Enregistre le fichier sous un nom aléatoire, puis crée le modèle « à valider ». */
    public function ajouter(Bien $bien, string $type, UploadedFile $fichier, array $credit): Modele3d
    {
        $chemin = $this->disque()->putFileAs("biens/{$bien->id}", $fichier, Str::uuid().'.glb');

        try {
            return $bien->modeles3d()->create($credit + [
                'type' => $type,
                'fichier_glb' => $chemin,
                'statut' => 'a_valider',
            ]);
        } catch (Throwable $erreur) {
            // Pas de ligne en base : on ne laisse pas de fichier orphelin.
            $this->disque()->delete($chemin);
            throw $erreur;
        }
    }

    /** Publie le modèle et dépublie l'ancien modèle publié du même type pour ce bien. */
    public function publier(Modele3d $modele): Modele3d
    {
        DB::transaction(function () use ($modele) {
            // Verrou sur le bien : deux publications simultanées ne laissent pas deux modèles publiés.
            Bien::whereKey($modele->bien_id)->lockForUpdate()->first();

            Modele3d::query()
                ->where('bien_id', $modele->bien_id)
                ->where('type', $modele->type)
                ->where('statut', 'publie')
                ->update(['statut' => 'a_valider']);

            $modele->update(['statut' => 'publie']);
        });

        return $modele;
    }

    /** Retire le modèle du site : il redevient visible par l'agence seulement. */
    public function depublier(Modele3d $modele): Modele3d
    {
        $modele->update(['statut' => 'a_valider']);

        return $modele;
    }

    /** Supprime la ligne, puis le fichier .glb. */
    public function supprimer(Modele3d $modele): void
    {
        $modele->delete();
        $this->disque()->delete($modele->fichier_glb);
    }

    private function disque(): Filesystem
    {
        return Storage::disk(config('modeles3d.disque'));
    }
}
