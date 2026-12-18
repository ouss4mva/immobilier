<?php

namespace App\Services;

use App\Models\Bien;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rôle : trouve les annonces proches d'une position.
 * Ticket Jira : IMMO-18
 *
 * Seuls les biens en location (courte ou longue) et disponibles sont cherchés. Deux étapes :
 * 1. un rectangle approximatif autour de la position, testé avec MBRContains sur localisations.position,
 *    la colonne qui porte l'index spatial (latitude et longitude n'ont pas d'index propre) ;
 * 2. la distance exacte avec ST_Distance_Sphere, pour garder le disque et trier du plus proche au plus loin.
 *
 * Le rectangle est volontairement un peu plus grand que le disque : il ne doit jamais écarter un bien
 * que l'étape 2 aurait gardé. Il ne passe pas l'antiméridien (longitude ±180), sans objet au Maroc.
 */
class AutourDeMoiService
{
    /** Un peu moins que les ~111,2 km d'un degré de latitude : le rectangle est légèrement agrandi. */
    private const KM_PAR_DEGRE = 111.0;

    private const LATITUDE_MAX = 89.9;

    /** Expression SQL de la distance en mètres entre un bien et la position (?, ?) = (longitude, latitude). */
    private const DISTANCE_M = 'ST_Distance_Sphere(localisations.position, ST_SRID(POINT(?, ?), 4326))';

    /**
     * @return Builder<Bien> biens avec un attribut distance_km, du plus proche au plus loin
     */
    public function rechercher(float $latitude, float $longitude, float $rayonKm): Builder
    {
        $position = [$longitude, $latitude]; // ordre de POINT(x, y) : longitude d'abord

        return Bien::query()
            ->select('biens.*')
            ->selectRaw('ROUND('.self::DISTANCE_M.' / 1000, 2) AS distance_km', $position)
            ->join('localisations', 'localisations.bien_id', '=', 'biens.id')
            ->where('biens.statut', 'disponible')
            ->whereIn('biens.transaction', ['location_courte', 'location_longue'])
            ->whereRaw(
                "MBRContains(ST_GeomFromText(?, 4326, 'axis-order=long-lat'), localisations.position)",
                [$this->rectangle($latitude, $longitude, $rayonKm)],
            )
            ->whereRaw(self::DISTANCE_M.' <= ?', [...$position, $rayonKm * 1000])
            ->orderBy('distance_km')
            ->orderBy('biens.id');
    }

    /** Polygone WKT (longitude latitude) qui contient tout le disque de rayon $rayonKm. */
    private function rectangle(float $latitude, float $longitude, float $rayonKm): string
    {
        $ecartLatitude = $rayonKm / self::KM_PAR_DEGRE;
        $sud = max(-self::LATITUDE_MAX, $latitude - $ecartLatitude);
        $nord = min(self::LATITUDE_MAX, $latitude + $ecartLatitude);

        // Un degré de longitude rétrécit vers les pôles : on prend la largeur au bord le plus éloigné de l'équateur.
        $cosinus = cos(deg2rad(max(abs($sud), abs($nord))));
        $ecartLongitude = min(180.0, $rayonKm / (self::KM_PAR_DEGRE * $cosinus));
        $ouest = max(-180.0, $longitude - $ecartLongitude);
        $est = min(180.0, $longitude + $ecartLongitude);

        return sprintf(
            'POLYGON((%1$F %3$F, %2$F %3$F, %2$F %4$F, %1$F %4$F, %1$F %3$F))',
            $ouest, $est, $sud, $nord,
        );
    }
}
