<?php

namespace App\Services;

use Carbon\CarbonInterface;

/** Umur TBS, estimasi ALB, dan status warna (Parameter_ALB_TBS.pdf). */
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

    /** ALB awal saat panen (%) menurut fraksi kematangan 1–3. */
    public static function albAwal(?int $fraksi = null): float
    {
        $tabel = config('tbs.alb_awal');

        return $tabel[$fraksi ?? config('tbs.fraksi_bawaan')] ?? $tabel[config('tbs.fraksi_bawaan')];
    }

    /** Estimasi ALB (%) = ALB awal + 0,1 × umur ÷ 24 (kenaikan alami TBS utuh). */
    public static function alb(float $umurJam, ?int $fraksi = null): float
    {
        return round(self::albAwal($fraksi) + config('tbs.laju_alb_per_hari') * $umurJam / 24, 2);
    }

    /** Hijau < 16 jam, Kuning 16–24 jam, Merah > 24 jam atau ALB melewati 3 %. */
    public static function status(float $umurJam, ?float $alb = null): string
    {
        if ($umurJam > config('tbs.batas_merah_jam') || ($alb !== null && $alb > config('tbs.batas_alb_merah'))) {
            return self::MERAH;
        }

        return $umurJam < config('tbs.batas_kuning_jam') ? self::HIJAU : self::KUNING;
    }

    /** Umur, ALB, dan status sekaligus. */
    public static function nilai(float $umurJam, ?int $fraksi = null): array
    {
        $alb = self::alb($umurJam, $fraksi);

        return ['umur' => $umurJam, 'alb' => $alb, 'status' => self::status($umurJam, $alb)];
    }
}
