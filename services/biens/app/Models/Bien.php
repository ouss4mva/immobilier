<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Rôle : table biens : annonce immobilière. Base biens_db.
 * Tickets Jira : IMMO-15, IMMO-16, IMMO-19
 *
 * reference, source et id_source ne sont pas remplissables en masse : BienService et le seeder des biens
 * de démonstration les posent eux-mêmes.
 *
 * @property int $id
 * @property int $agence_id
 * @property int|null $agent_id
 * @property string $statut
 */
class Bien extends Model
{
    // Valeurs autorisées : identiques aux ENUM de la migration create_biens_table.
    public const TYPES = ['appartement', 'maison', 'villa', 'riad', 'studio', 'duplex', 'terrain', 'bureau', 'local_commercial'];

    public const TRANSACTIONS = ['vente', 'location_courte', 'location_longue'];

    public const STATUTS = ['brouillon', 'disponible', 'reserve', 'loue', 'vendu'];

    // Statuts qu'une agence peut choisir à la création ; reserve, loue et vendu viennent ensuite.
    public const STATUTS_A_LA_CREATION = ['brouillon', 'disponible'];

    // Source d'un bien saisi par l'agence (les biens de démonstration gardent celle du CSV).
    public const SOURCE_AGENCE = 'agence';

    protected $table = 'biens';

    // agence_id et agent_id ne sont pas remplissables en masse : ils viennent du JWT
    // de l'utilisateur connecté, jamais du corps de la requête (une agence ne crée pas de bien pour une autre).
    protected $fillable = [
        'titre',
        'description',
        'mode_description',
        'statut_description',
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

    /** Photo principale (IMMO-19) : la photo d'ordre 0, ou null si le bien n'a pas de photo. */
    public function photoPrincipale(): HasOne
    {
        return $this->hasOne(Media::class, 'bien_id')
            ->ofMany(['ordre' => 'min', 'id' => 'min'], fn ($requete) => $requete->where('type', 'photo'));
    }

    public function modeles3d(): HasMany
    {
        return $this->hasMany(Modele3d::class, 'bien_id');
    }
}
