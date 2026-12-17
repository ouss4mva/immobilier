<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rôle : crée la table modeles_3d dans biens_db (vue 3D intérieure ou extérieure d'un bien).
 * Tickets Jira : IMMO-15, IMMO-20
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modeles_3d', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bien_id')->constrained('biens')->cascadeOnDelete();
            $table->enum('type', ['interieur', 'exterieur']);
            $table->string('fichier_glb', 500)->nullable()->comment('Vide pendant la conversion ou en cas d’échec');
            $table->enum('statut', ['en_traitement', 'a_valider', 'publie', 'echec'])->default('en_traitement');
            $table->timestamps();

            // Modèle publié d'un bien pour un type donné (sert aussi d'index à la clé étrangère).
            $table->index(['bien_id', 'type', 'statut']);
        });

        // Un modèle à valider ou publié a forcément son fichier GLB.
        DB::statement("ALTER TABLE modeles_3d
            ADD CONSTRAINT modeles_3d_fichier_si_pret
            CHECK (statut IN ('en_traitement', 'echec') OR fichier_glb IS NOT NULL)");
    }

    public function down(): void
    {
        Schema::dropIfExists('modeles_3d');
    }
};
