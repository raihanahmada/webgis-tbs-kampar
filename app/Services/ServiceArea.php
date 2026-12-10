<?php

namespace App\Services;

use RuntimeException;

/**
 * Zona waktu tempuh 46 PKS (Service Area ArcMap, Rings 0–30 … 180–240 menit, arah menuju PKS).
 * Titik asal dicek masuk ke zona mana untuk tiap PKS (point-in-polygon, aturan even-odd untuk lubang).
 */
class ServiceArea
{
    private static ?array $indeks = null;

    /** @return array<string, list<array{dari:int, sampai:int, bbox:array, poligon:array}>> */
    public static function indeks(): array
    {
        if (self::$indeks === null) {
            $path = config('tbs.service_area_path');
            $isi = @file_get_contents($path);
            if ($isi === false) {
                throw new RuntimeException('Indeks service area tidak ditemukan. Jalankan scripts/data/02_susun_data_web.py.');
            }
            self::$indeks = json_decode($isi, true, flags: JSON_THROW_ON_ERROR);
        }

        return self::$indeks;
    }

    /**
     * Zona yang memuat titik, untuk setiap PKS yang terjangkau.
     *
     * @return array<string, array{dari:int, sampai:int}>
     */
    public static function zonaUntuk(float $lat, float $lng): array
    {
        $hasil = [];
        foreach (self::indeks() as $idPks => $daftarZona) {
            // urut dari zona tercepat; jika tepi zona hasil penyederhanaan bertumpuk, zona tercepat dipakai
            foreach ($daftarZona as $z) {
                [$x1, $y1, $x2, $y2] = $z['bbox'];
                if ($lng < $x1 || $lng > $x2 || $lat < $y1 || $lat > $y2) {
                    continue;
                }
                if (self::dalamPoligon($lng, $lat, $z['poligon'])) {
                    $hasil[$idPks] = ['dari' => $z['dari'], 'sampai' => $z['sampai']];
                    break;
                }
            }
        }

        return $hasil;
    }

    /** $poligon = [[cincin luar, lubang, ...], ...] dengan koordinat [lng, lat]. */
    private static function dalamPoligon(float $x, float $y, array $poligon): bool
    {
        foreach ($poligon as $cincinCincin) {
            $di = false;
            foreach ($cincinCincin as $cincin) {
                if (self::potongSinar($x, $y, $cincin)) {
                    $di = ! $di;
                }
            }
            if ($di) {
                return true;
            }
        }

        return false;
    }

    /** Ray casting: true jika sinar horizontal dari titik memotong cincin sebanyak ganjil kali. */
    private static function potongSinar(float $x, float $y, array $cincin): bool
    {
        $di = false;
        $n = count($cincin);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            [$xi, $yi] = $cincin[$i];
            [$xj, $yj] = $cincin[$j];
            if (($yi > $y) !== ($yj > $y) && $x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi) {
                $di = ! $di;
            }
        }

        return $di;
    }
}
