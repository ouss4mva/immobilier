<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rôle : ajoute à biens sa référence, son origine (source, id_source) et l'état de sa description.
 * Ticket Jira : IMMO-15
 *
 * reference est unique : le seeder des biens de démonstration s'en sert pour ne pas créer de doublons.
 * Un bien saisi par l'agence a la source « agence » et une référence AG-00001 (BienService).
 * mode_description et statut_description préparent la description automatique (IMMO-21) :
 * manuel / redigee si l'agence a écrit le texte, auto / a_generer s'il reste à générer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biens', function (Blueprint $table) {
            $table->string('reference', 30)->nullable()->unique()->after('id');
            $table->string('source', 30)->nullable()->after('agent_id')->comment('agence, ou jeu de données d’origine');
            $table->string('id_source', 60)->nullable()->after('source')->comment('Identifiant dans le jeu d’origine');
            $table->enum('mode_description', ['manuel', 'auto'])->nullable()->after('description');
            $table->enum('statut_description', ['redigee', 'a_generer'])->nullable()->after('mode_description');
        });
    }

    public function down(): void
    {
        Schema::table('biens', function (Blueprint $table) {
            $table->dropUnique(['reference']);
            $table->dropColumn(['reference', 'source', 'id_source', 'mode_description', 'statut_description']);
        });
    }
};
