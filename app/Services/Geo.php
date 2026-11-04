<?php

namespace App\Services;

class Geo
{
    /** Jarak garis lurus dua titik (km) dengan rumus haversine. */
    public static function km(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = M_PI / 180;
        $h = sin(($lat2 - $lat1) * $r / 2) ** 2
            + cos($lat1 * $r) * cos($lat2 * $r) * sin(($lng2 - $lng1) * $r / 2) ** 2;

        return 2 * 6371 * asin(sqrt($h));
    }
}
