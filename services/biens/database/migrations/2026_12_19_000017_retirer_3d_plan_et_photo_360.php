<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Rôle : retire le plan 2D, la photo 360° et les modèles 3D (fonctions abandonnées).
 * Ticket Jira : IMMO-19 (galerie : photos seulement), IMMO-20 abandonné
 *
 * up()   : efface les fichiers des plans, photos 360° et modèles .glb, supprime leurs lignes,
 *          limite le type des médias à « photo » et supprime la table modeles_3d.
 * down() : remet les trois types de médias et recrée la table modeles_3d, vide
 *          (les lignes et fichiers supprimés ne reviennent pas).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->effacerLesFichiers();

        DB::table('medias')->whereIn('type', ['plan_2d', 'photo_360'])->delete();
        DB::statement("ALTER TABLE medias MODIFY type ENUM('photo') NOT NULL");

        Schema::dropIfExists('modeles_3d');
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE medias MODIFY type ENUM('photo', 'plan_2d', 'photo_360') NOT NULL");

        if (! Schema::hasTable('modeles_3d')) {
            $this->recreerLaTableModeles3d();
        }
    }

    /** Efface du disque les fichiers des lignes supprimées (image + miniature, ou fichier .glb). */
    private function effacerLesFichiers(): void
    {
        $chemins = DB::table('medias')->whereIn('type', ['plan_2d', 'photo_360'])->pluck('chemin')
            ->flatMap(fn (string $chemin) => [$chemin, preg_replace('/(\.\w+)$/', '-min$1', $chemin)]);

        if (Schema::hasTable('modeles_3d')) {
            $chemins = $chemins->merge(DB::table('modeles_3d')->whereNotNull('fichier_glb')->pluck('fichier_glb'));
        }

        if ($chemins->isNotEmpty()) {
            Storage::disk(config('medias.disque'))->delete($chemins->all());
        }
    }

    /** Même structure que les migrations 000011 et 000012. */
    private function recreerLaTableModeles3d(): void
    {
        Schema::create('modeles_3d', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bien_id')->constrained('biens')->cascadeOnDelete();
            $table->enum('type', ['interieur', 'exterieur']);
            $table->string('fichier_glb', 500)->nullable()->comment('Vide pendant la conversion ou en cas d’échec');
            $table->enum('statut', ['en_traitement', 'a_valider', 'publie', 'echec'])->default('en_traitement');
            $table->string('credit_auteur', 255);
            $table->enum('credit_licence', ['CC0', 'CC-BY', 'propre']);
            $table->string('credit_url', 500)->nullable();
            $table->timestamps();

            $table->index(['bien_id', 'type', 'statut']);
        });

        DB::statement("ALTER TABLE modeles_3d
            ADD CONSTRAINT modeles_3d_fichier_si_pret
            CHECK (statut IN ('en_traitement', 'echec') OR fichier_glb IS NOT NULL)");
    }
};
