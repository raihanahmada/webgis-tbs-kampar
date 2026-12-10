<?php

namespace App\Services;

use App\Models\Pks;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Mengurutkan PKS tujuan dari titik asal (GPS HP) berdasarkan zona service area tempat titik itu berada. */
class Rekomendasi
{
    /**
     * @return Collection<int, array{pks: Pks, dari: int, menit: int, jarak_lurus_km: float, umur_tiba: float, status: string, alb: float}>
     */
    public static function untuk(float $lat, float $lng, CarbonInterface $waktuPanen, ?int $fraksi, CarbonInterface $sekarang): Collection
    {
        $zona = ServiceArea::zonaUntuk($lat, $lng);
        if ($zona === []) {
            return collect();
        }

        $umurSekarang = MutuTbs::umurJam($waktuPanen, $sekarang);

        return Pks::query()
            ->whereIn('id_pks', array_keys($zona))
            ->get()
            ->map(function (Pks $pks) use ($zona, $lat, $lng, $umurSekarang, $fraksi) {
                $z = $zona[$pks->id_pks];
                // batas atas zona dipakai untuk perkiraan umur saat tiba (perkiraan aman)
                $nilai = MutuTbs::nilai($umurSekarang + $z['sampai'] / 60, $fraksi);

                return [
                    'pks' => $pks,
                    'dari' => $z['dari'],
                    'menit' => $z['sampai'],
                    'jarak_lurus_km' => Geo::km($lat, $lng, $pks->lat, $pks->lng),
                    'umur_tiba' => $nilai['umur'],
                    'status' => $nilai['status'],
                    'alb' => $nilai['alb'],
                ];
            })
            ->filter(fn ($r) => $r['menit'] <= config('tbs.maks_waktu_tempuh_menit'))
            // zona tercepat dulu; dalam zona yang sama, jarak garis lurus terpendek
            ->sortBy([['menit', 'asc'], ['jarak_lurus_km', 'asc']])
            ->values();
    }
}
