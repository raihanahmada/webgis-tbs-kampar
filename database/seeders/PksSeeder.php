<?php

namespace Database\Seeders;

use App\Models\Pks;
use App\Services\DataSpasial;
use Illuminate\Database\Seeder;

/** Mengisi tabel pks dari pks_kampar.geojson + waktu_tempuh_ram_pks.csv. */
class PksSeeder extends Seeder
{
    public function run(): void
    {
        $waktu = DataSpasial::waktuTempuh();

        foreach (DataSpasial::geojson('pks_kampar.geojson')['features'] as $f) {
            $p = $f['properties'];
            [$lng, $lat] = $f['geometry']['coordinates'];

            Pks::updateOrCreate(['id_pks' => $p['id_pks']], [
                'nama' => $p['nama'],
                'perusahaan' => $p['perusahaan'] ?? null,
                'kecamatan' => $p['kecamatan'],
                'lat' => $lat,
                'lng' => $lng,
                'kapasitas' => $p['kapasitas'] ?? null,
                'waktu_menit' => $waktu[$p['id_pks']]['waktu_mnt'] ?? null,
                'jarak_km' => $waktu[$p['id_pks']]['jarak_km'] ?? null,
            ]);
        }
    }
}
