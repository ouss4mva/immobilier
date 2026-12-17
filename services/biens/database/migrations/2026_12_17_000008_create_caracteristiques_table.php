<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rôle : crée la table caracteristiques dans biens_db (une seule ligne par bien).
 * Tickets Jira : IMMO-15, IMMO-16
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caracteristiques', function (Blueprint $table) {
            // bien_id est la clé primaire : la base refuse une deuxième ligne pour le même bien.
            $table->unsignedBigInteger('bien_id')->primary();
            $table->decimal('surface', 8, 2)->comment('En m²');
            $table->unsignedTinyInteger('nb_chambres')->default(0);
            $table->unsignedTinyInteger('nb_salles_bain')->default(0);
            $table->tinyInteger('etage')->nullable()->comment('0 = rez-de-chaussée ; vide pour une maison, une villa ou un terrain');
            $table->unsignedSmallInteger('age')->nullable()->comment('Âge du bâtiment en années ; vide si inconnu');
            $table->enum('etat', ['neuf', 'bon_etat', 'a_renover'])->nullable()->comment('Vide si inconnu');
            $table->boolean('ascenseur')->default(false);
            $table->boolean('parking')->default(false);
            $table->boolean('piscine')->default(false);
            $table->boolean('jardin')->default(false);
            $table->boolean('securite')->default(false);

            $table->foreign('bien_id')->references('id')->on('biens')->cascadeOnDelete();
            // Filtres « chambres » et « surface » (IMMO-17).
            $table->index(['nb_chambres', 'surface']);
        });

        DB::statement('ALTER TABLE caracteristiques
            ADD CONSTRAINT caracteristiques_surface_positive CHECK (surface > 0),
            ADD CONSTRAINT caracteristiques_etage_plausible CHECK (etage BETWEEN -5 AND 120)');
    }

    public function down(): void
    {
        Schema::dropIfExists('caracteristiques');
    }
};
