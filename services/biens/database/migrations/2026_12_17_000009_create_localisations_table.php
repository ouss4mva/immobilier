<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rôle : crée la table localisations dans biens_db (une seule ligne par bien),
 * avec un index spatial pour la recherche « autour de moi ».
 * Tickets Jira : IMMO-15, IMMO-18
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('localisations', function (Blueprint $table) {
            $table->unsignedBigInteger('bien_id')->primary();
            $table->string('ville', 100);
            $table->string('quartier', 100)->nullable()->comment('Vide si inconnu');
            $table->string('adresse', 255)->nullable()->comment('Adresse exacte, que l’agence peut ne pas publier');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            $table->foreign('bien_id')->references('id')->on('biens')->cascadeOnDelete();
            // Filtre « quartier » (IMMO-17), toujours à l'intérieur d'une ville.
            $table->index(['ville', 'quartier']);
        });

        // position est calculée par MySQL à partir de latitude et longitude : elle ne peut pas
        // diverger. Elle sert à ST_Distance_Sphere ; l'index spatial exige une colonne NOT NULL avec SRID.
        DB::statement('ALTER TABLE localisations
            ADD COLUMN position POINT
                GENERATED ALWAYS AS (ST_SRID(POINT(longitude, latitude), 4326)) STORED SRID 4326 NOT NULL,
            ADD SPATIAL INDEX localisations_position_spatial (position),
            ADD CONSTRAINT localisations_latitude_valide CHECK (latitude BETWEEN -90 AND 90),
            ADD CONSTRAINT localisations_longitude_valide CHECK (longitude BETWEEN -180 AND 180)');
    }

    public function down(): void
    {
        Schema::dropIfExists('localisations');
    }
};
