<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rôle : table modeles_3d : vue 3D intérieure ou extérieure d'une annonce. Base biens_db.
 * Tickets Jira : IMMO-15, IMMO-20
 */
class Modele3d extends Model
{
    protected $table = 'modeles_3d';

    protected $fillable = [
        'type',
        'fichier_glb',
        'statut',
    ];

    public function bien(): BelongsTo
    {
        return $this->belongsTo(Bien::class, 'bien_id');
    }
}
