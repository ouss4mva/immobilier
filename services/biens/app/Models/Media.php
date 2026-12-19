<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rôle : table medias : photos d'une annonce. Base biens_db.
 * Tickets Jira : IMMO-15, IMMO-19
 *
 * Chaque média a deux fichiers sur le disque :
 *   biens/12/3f6c…e1.jpg      l'image (chemin enregistré en base)
 *   biens/12/3f6c…e1-min.jpg  sa miniature (même nom, suffixe -min)
 *
 * @property int $id
 * @property int $bien_id
 * @property string $type
 * @property string $chemin
 * @property int $ordre
 * @property string|null $credit  auteur ou source de la photo (photos de démonstration)
 */
class Media extends Model
{
    /** Seul type accepté : la photo (la 3D et le plan 2D ont été abandonnés). */
    public const TYPES_TELEVERSABLES = ['photo'];

    protected $table = 'medias';

    protected $fillable = [
        'type',
        'chemin',
        'ordre',
        'credit',
    ];

    protected function casts(): array
    {
        return [
            'ordre' => 'integer',
        ];
    }

    public function bien(): BelongsTo
    {
        return $this->belongsTo(Bien::class, 'bien_id');
    }

    /** biens/12/abc.jpg → biens/12/abc-min.jpg */
    public static function cheminDeLaMiniature(string $chemin): string
    {
        return preg_replace('/(\.\w+)$/', '-min$1', $chemin);
    }

    public function cheminMiniature(): string
    {
        return self::cheminDeLaMiniature($this->chemin);
    }

    /** Adresse publique de l'image, relative au site (/api/biens/fichiers/…). */
    public function url(): string
    {
        return config('medias.prefixe_url').$this->chemin;
    }

    public function urlMiniature(): string
    {
        return config('medias.prefixe_url').$this->cheminMiniature();
    }
}
