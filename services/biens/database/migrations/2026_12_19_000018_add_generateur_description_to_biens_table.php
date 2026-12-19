<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rôle : garde l'origine d'une description automatique : gemini (rédigée en ligne) ou modele
 * (phrases assemblées en PHP). Vide pour une description écrite par l'agence ou encore à générer.
 * Ticket Jira : IMMO-21
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biens', function (Blueprint $table) {
            $table->enum('generateur_description', ['gemini', 'modele'])->nullable()->after('statut_description');
        });
    }

    public function down(): void
    {
        Schema::table('biens', function (Blueprint $table) {
            $table->dropColumn('generateur_description');
        });
    }
};
