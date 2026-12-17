<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rôle : table localisations : adresse et coordonnées d'une annonce (une seule ligne par bien). Base biens_db.
 * Tickets Jira : IMMO-15, IMMO-18
 */
class Localisation extends Model
{
    protected $table = 'localisations';

    protected $primaryKey = 'bien_id';

    public $incrementing = false;

    public $timestamps = false;

    // position n'est jamais écrite : MySQL la calcule à partir de latitude et longitude.
    protected $fillable = [
        'ville',
        'quartier',
        'adresse',
        'latitude',
        'longitude',
    ];

    // position est un binaire spatial : illisible en JSON, inutile côté client.
    protected $hidden = [
        'position',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function bien(): BelongsTo
    {
        return $this->belongsTo(Bien::class, 'bien_id');
    }
}
