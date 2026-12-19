<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rôle : table caracteristiques : caractéristiques d'une annonce (une seule ligne par bien). Base biens_db.
 * Tickets Jira : IMMO-15, IMMO-16
 *
 * Une information inconnue reste null (chambres d'un terrain, équipements non précisés…), jamais 0 ni false.
 */
class Caracteristique extends Model
{
    // Valeurs autorisées : identiques à l'ENUM de la migration create_caracteristiques_table.
    public const ETATS = ['neuf', 'bon_etat', 'a_renover'];

    // Tranches d'âge du bâtiment, reprises du CSV de démonstration ; vérifiées à la saisie (pas d'ENUM en base).
    public const ANCIENNETES = ["Moins d'un an", '1-5 ans', '5-10 ans', '10-20 ans', '20-30 ans', '30-50 ans', '50-70 ans'];

    // Équipements : oui, non, ou null si l'annonce n'en dit rien.
    public const EQUIPEMENTS = ['ascenseur', 'parking', 'piscine', 'jardin', 'securite', 'terrasse'];

    protected $table = 'caracteristiques';

    protected $primaryKey = 'bien_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'surface',
        'nb_chambres',
        'nb_salles_bain',
        'nb_voyageurs_max',
        'etage',
        'age',
        'anciennete',
        'annee_construction',
        'etat',
        'ascenseur',
        'parking',
        'piscine',
        'jardin',
        'securite',
        'terrasse',
    ];

    protected function casts(): array
    {
        return [
            'surface' => 'decimal:2',
            'nb_chambres' => 'integer',
            'nb_salles_bain' => 'integer',
            'nb_voyageurs_max' => 'integer',
            'etage' => 'integer',
            'age' => 'integer',
            'annee_construction' => 'integer',
            'ascenseur' => 'boolean',
            'parking' => 'boolean',
            'piscine' => 'boolean',
            'jardin' => 'boolean',
            'securite' => 'boolean',
            'terrasse' => 'boolean',
        ];
    }

    public function bien(): BelongsTo
    {
        return $this->belongsTo(Bien::class, 'bien_id');
    }
}
