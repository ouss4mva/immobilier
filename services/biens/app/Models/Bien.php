<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Rôle : table biens : annonce immobilière. Base biens_db.
 * Tickets Jira : IMMO-15, IMMO-16
 */
class Bien extends Model
{
    protected $table = 'biens';

    // agence_id et agent_id ne sont pas remplissables en masse : ils viennent du JWT
    // de l'utilisateur connecté, jamais du corps de la requête (une agence ne crée pas de bien pour une autre).
    protected $fillable = [
        'titre',
        'description',
        'type_bien',
        'transaction',
        'prix',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'agence_id' => 'integer',
            'agent_id' => 'integer',
            'prix' => 'decimal:2',
        ];
    }

    public function caracteristique(): HasOne
    {
        return $this->hasOne(Caracteristique::class, 'bien_id');
    }

    public function localisation(): HasOne
    {
        return $this->hasOne(Localisation::class, 'bien_id');
    }

    public function medias(): HasMany
    {
        return $this->hasMany(Media::class, 'bien_id')->orderBy('type')->orderBy('ordre');
    }

    public function modeles3d(): HasMany
    {
        return $this->hasMany(Modele3d::class, 'bien_id');
    }
}
