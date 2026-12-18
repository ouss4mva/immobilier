<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rôle : table modeles_3d : vue 3D intérieure ou extérieure d'une annonce, avec le crédit de son auteur. Base biens_db.
 * Tickets Jira : IMMO-15, IMMO-20
 *
 * Statuts utilisés : a_valider (envoyé, visible par l'agence seulement) et publie (visible par tous).
 * Un seul modèle publié par type et par bien : Modele3dService s'en charge.
 *
 * @property int $id
 * @property int $bien_id
 * @property string $type
 * @property string $fichier_glb
 * @property string $statut
 * @property string $credit_auteur
 * @property string $credit_licence
 * @property string|null $credit_url
 */
class Modele3d extends Model
{
    public const TYPES = ['interieur', 'exterieur'];

    protected $table = 'modeles_3d';

    protected $fillable = [
        'type',
        'fichier_glb',
        'statut',
        'credit_auteur',
        'credit_licence',
        'credit_url',
    ];

    public function bien(): BelongsTo
    {
        return $this->belongsTo(Bien::class, 'bien_id');
    }

    /** Adresse publique du fichier .glb, relative au site (/api/biens/fichiers/…). */
    public function url(): string
    {
        return config('medias.prefixe_url').$this->fichier_glb;
    }
}
