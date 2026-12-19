<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rôle : donne à caracteristiques les attributs des biens de démonstration (CSV biens_demo_maroc.csv).
 * Ticket Jira : IMMO-15
 *
 * Une information inconnue reste NULL, jamais 0 ni « non » : un terrain n'a pas de chambres,
 * une location à la nuit n'indique pas ses salles de bain, et la plupart des annonces ne disent rien
 * de l'ascenseur. Les chambres, salles de bain et équipements acceptent donc NULL, sans valeur par défaut.
 */
return new class extends Migration
{
    private const EQUIPEMENTS = ['ascenseur', 'parking', 'piscine', 'jardin', 'securite'];

    public function up(): void
    {
        Schema::table('caracteristiques', function (Blueprint $table) {
            $table->unsignedTinyInteger('nb_chambres')->nullable()->default(null)->change();
            $table->unsignedTinyInteger('nb_salles_bain')->nullable()->default(null)->change();
            foreach (self::EQUIPEMENTS as $equipement) {
                $table->boolean($equipement)->nullable()->default(null)->change();
            }

            $table->unsignedTinyInteger('nb_voyageurs_max')->nullable()->after('nb_salles_bain')->comment('Location à la nuit');
            $table->boolean('terrasse')->nullable()->after('securite');
            // Texte et non ENUM : Laravel n'échappe pas l'apostrophe de « Moins d'un an » dans un ENUM.
            // La liste des tranches est vérifiée par l'application (Caracteristique::ANCIENNETES).
            $table->string('anciennete', 20)->nullable()->after('age')->comment('Tranche d’âge du bâtiment, ex. 10-20 ans');
            $table->unsignedSmallInteger('annee_construction')->nullable()->after('anciennete');
        });
    }

    public function down(): void
    {
        Schema::table('caracteristiques', function (Blueprint $table) {
            $table->dropColumn(['nb_voyageurs_max', 'terrasse', 'anciennete', 'annee_construction']);
        });

        // Retour aux colonnes obligatoires : une valeur inconnue redevient 0 ou « non ».
        DB::table('caracteristiques')->whereNull('nb_chambres')->update(['nb_chambres' => 0]);
        DB::table('caracteristiques')->whereNull('nb_salles_bain')->update(['nb_salles_bain' => 0]);
        foreach (self::EQUIPEMENTS as $equipement) {
            DB::table('caracteristiques')->whereNull($equipement)->update([$equipement => false]);
        }

        Schema::table('caracteristiques', function (Blueprint $table) {
            $table->unsignedTinyInteger('nb_chambres')->nullable(false)->default(0)->change();
            $table->unsignedTinyInteger('nb_salles_bain')->nullable(false)->default(0)->change();
            foreach (self::EQUIPEMENTS as $equipement) {
                $table->boolean($equipement)->nullable(false)->default(false)->change();
            }
        });
    }
};
