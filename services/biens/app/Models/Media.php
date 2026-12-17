<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rôle : table medias : photo, plan 2D ou photo 360° d'une annonce. Base biens_db.
 * Tickets Jira : IMMO-15, IMMO-19
 */
class Media extends Model
{
    protected $table = 'medias';

    protected $fillable = [
        'type',
        'chemin',
        'ordre',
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
}
