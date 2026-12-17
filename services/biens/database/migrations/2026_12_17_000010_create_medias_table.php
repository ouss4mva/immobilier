<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rôle : crée la table medias dans biens_db (photos, plan 2D et photos 360° d'un bien).
 * Tickets Jira : IMMO-15, IMMO-19
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bien_id')->constrained('biens')->cascadeOnDelete();
            $table->enum('type', ['photo', 'plan_2d', 'photo_360']);
            $table->string('chemin', 500)->unique()->comment('Chemin du fichier sur le disque de stockage');
            $table->unsignedSmallInteger('ordre')->default(0)->comment('Position dans la galerie');
            $table->timestamps();

            // Galerie d'un bien : ses médias d'un type, dans l'ordre (sert aussi d'index à la clé étrangère).
            $table->index(['bien_id', 'type', 'ordre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medias');
    }
};
