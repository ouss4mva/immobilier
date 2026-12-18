<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rôle : ajoute à modeles_3d le crédit de l'auteur du modèle (nom, licence, lien).
 * Ticket Jira : IMMO-20
 *
 * Licences proposées : CC0, CC-BY, ou « propre » (modèle réalisé par l'agence).
 * Les licences NC (pas d'usage commercial) et ND (pas de modification) ne conviennent pas
 * à un site d'annonces : elles ne sont pas dans la liste.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modeles_3d', function (Blueprint $table) {
            $table->string('credit_auteur', 255)->after('statut');
            $table->enum('credit_licence', ['CC0', 'CC-BY', 'propre'])->after('credit_auteur');
            $table->string('credit_url', 500)->nullable()->after('credit_licence');
        });
    }

    public function down(): void
    {
        Schema::table('modeles_3d', function (Blueprint $table) {
            $table->dropColumn(['credit_auteur', 'credit_licence', 'credit_url']);
        });
    }
};
