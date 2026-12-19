<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rôle : retire agence_id de biens : l'application sert une seule agence, tous les biens sont les siens.
 * Ticket Jira : IMMO-15
 *
 * agent_id reste : c'est l'agent responsable du bien (vide pour un bien de démonstration).
 * La recherche publique garde son index (statut, transaction, prix).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biens', function (Blueprint $table) {
            $table->dropIndex(['agence_id', 'statut']);
            $table->dropColumn('agence_id');
        });
    }

    public function down(): void
    {
        // Retour en arrière : tous les biens reviennent à l'agence 1.
        Schema::table('biens', function (Blueprint $table) {
            $table->unsignedBigInteger('agence_id')->default(1)->after('id')->comment('Agence propriétaire (service auth)');
            $table->index(['agence_id', 'statut']);
        });
    }
};
