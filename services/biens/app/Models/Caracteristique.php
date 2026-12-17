<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rôle : table caracteristiques : caractéristiques d'une annonce (une seule ligne par bien). Base biens_db.
 * Tickets Jira : IMMO-15, IMMO-16
 */
class Caracteristique extends Model
{
    // Valeurs autorisées : identiques à l'ENUM de la migration create_caracteristiques_table.
    public const ETATS = ['neuf', 'bon_etat', 'a_renover'];

    protected $table = 'caracteristiques';

    protected $primaryKey = 'bien_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'surface',
        'nb_chambres',
        'nb_salles_bain',
        'etage',
        'age',
        'etat',
        'ascenseur',
        'parking',
        'piscine',
        'jardin',
        'securite',
    ];

    protected function casts(): array
    {
        return [
            'surface' => 'decimal:2',
            'nb_chambres' => 'integer',
            'nb_salles_bain' => 'integer',
            'etage' => 'integer',
            'age' => 'integer',
            'ascenseur' => 'boolean',
            'parking' => 'boolean',
            'piscine' => 'boolean',
            'jardin' => 'boolean',
            'securite' => 'boolean',
        ];
    }

    public function bien(): BelongsTo
    {
        return $this->belongsTo(Bien::class, 'bien_id');
    }
}
