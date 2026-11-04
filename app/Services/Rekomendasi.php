<?php

namespace App\Services;

use App\Models\Pks;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Mengurutkan PKS tujuan dari RAM mitra berdasarkan waktu tempuh model. */
class Rekomendasi
{
    /**
     * @return Collection<int, array{pks: Pks, menit: float, jarak_km: float|null, jarak_lurus_km: float, umur_tiba: float, status: string, alb: float}>
     */
    public static function untuk(CarbonInterface $waktuPanen, CarbonInterface $sekarang): Collection
    {
        $ram = DataSpasial::ram();
        $umurSekarang = MutuTbs::umurJam($waktuPanen, $sekarang);

        return Pks::query()
            ->whereNotNull('waktu_menit')
            ->where('waktu_menit', '<=', config('tbs.maks_waktu_tempuh_menit'))
            ->get()
            ->map(function (Pks $pks) use ($ram, $umurSekarang) {
                $umurTiba = $umurSekarang + $pks->waktu_menit / 60;

                return [
                    'pks' => $pks,
                    'menit' => $pks->waktu_menit,
                    'jarak_km' => $pks->jarak_km,
                    'jarak_lurus_km' => Geo::km($ram['lat'], $ram['lng'], $pks->lat, $pks->lng),
                    'umur_tiba' => $umurTiba,
                    'status' => MutuTbs::status($umurTiba),
                    'alb' => MutuTbs::alb($umurTiba),
                ];
            })
            // waktu tempuh terkecil dulu; jika seri, jarak garis lurus terpendek
            ->sortBy([['menit', 'asc'], ['jarak_lurus_km', 'asc']])
            ->values();
    }
}
