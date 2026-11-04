<?php

namespace App\Support;

/** Format angka dan durasi gaya Indonesia untuk tampilan. */
class Format
{
    public static function angka(?float $nilai, int $desimal = 1): string
    {
        return $nilai === null ? '–' : number_format($nilai, $desimal, ',', '.');
    }

    /** 75 menit → "1 j 15 m". */
    public static function durasi(?float $menit): string
    {
        if ($menit === null) {
            return '–';
        }
        $m = (int) round($menit);

        return intdiv($m, 60).' j '.str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT).' m';
    }

    /** Class CSS untuk chip status mutu. */
    public static function chip(?string $status): string
    {
        return 'chip chip-'.strtolower($status ?? 'netral');
    }
}
