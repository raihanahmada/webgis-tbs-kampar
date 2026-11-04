<?php

namespace App\Services;

use Carbon\CarbonInterface;

/** Umur TBS, status warna, dan perkiraan kenaikan ALB. */
class MutuTbs
{
    public const HIJAU = 'Hijau';

    public const KUNING = 'Kuning';

    public const MERAH = 'Merah';

    /** Umur TBS (jam) dari waktu panen sampai titik waktu tertentu. */
    public static function umurJam(CarbonInterface $panen, CarbonInterface $saat): float
    {
        return max(0, $panen->diffInSeconds($saat, false) / 3600);
    }

    /** Hijau < 12 jam, Kuning 12–24 jam, Merah > 24 jam. */
    public static function status(float $umurJam): string
    {
        if ($umurJam < config('tbs.batas_kuning_jam')) {
            return self::HIJAU;
        }

        return $umurJam <= config('tbs.batas_merah_jam') ? self::KUNING : self::MERAH;
    }

    /** Perkiraan kenaikan minimum ALB buah (%) = 0,21 × umur ÷ 24. */
    public static function alb(float $umurJam): float
    {
        return round(config('tbs.laju_alb_per_hari') * $umurJam / 24, 3);
    }
}
