<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rôle : crée la table biens dans biens_db (une ligne = une annonce).
 * Tickets Jira : IMMO-15, IMMO-16
 *
 * agence_id et agent_id viennent du service auth : ce ne sont pas des clés
 * étrangères SQL, un service ne lit jamais la base d'un autre (cahier des charges, section 8).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agence_id')->comment('Agence propriétaire (service auth)');
            $table->unsignedBigInteger('agent_id')->nullable()->comment('Agent responsable (service auth) ; vide pour un bien importé du dataset');
            $table->string('titre', 150);
            $table->text('description')->nullable()->comment('Vide tant que la description automatique (IMMO-21) ne l’a pas générée');
            $table->enum('type_bien', ['appartement', 'maison', 'villa', 'riad', 'studio', 'duplex', 'terrain', 'bureau', 'local_commercial']);
            $table->enum('transaction', ['vente', 'location_courte', 'location_longue']);
            $table->decimal('prix', 12, 2)->comment('En DH : prix de vente, par nuit (location courte) ou par mois (location longue)');
            $table->enum('statut', ['brouillon', 'disponible', 'reserve', 'loue', 'vendu'])->default('brouillon');
            $table->timestamps();

            // Tableau de bord d'une agence : ses biens, par statut.
            $table->index(['agence_id', 'statut']);
            $table->index('agent_id');
            // Recherche publique : biens disponibles, par transaction, filtrés sur le prix (IMMO-17).
            $table->index(['statut', 'transaction', 'prix']);
        });

        DB::statement('ALTER TABLE biens
            ADD CONSTRAINT biens_prix_positif CHECK (prix > 0),
            ADD CONSTRAINT biens_titre_non_vide CHECK (CHAR_LENGTH(TRIM(titre)) > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('biens');
    }
};
