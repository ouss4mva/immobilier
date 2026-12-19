<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rôle : ajoute à la table medias le crédit d'une photo (auteur ou source), affiché sous l'image.
 * Ticket Jira : IMMO-19 (photos de démonstration)
 *
 * Facultatif : une photo envoyée par l'agence n'a pas de crédit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medias', function (Blueprint $table) {
            $table->string('credit', 255)->nullable()->after('ordre')->comment('Auteur ou source de la photo, affiché sous l’image');
        });
    }

    public function down(): void
    {
        Schema::table('medias', function (Blueprint $table) {
            $table->dropColumn('credit');
        });
    }
};
