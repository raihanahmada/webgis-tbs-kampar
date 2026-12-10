<?php

namespace Database\Seeders;

use App\Models\Pks;
use App\Services\DataSpasial;
use Illuminate\Database\Seeder;

/** Mengisi tabel pks dari pks_kampar.geojson (46 PKS yang dipakai Network Analyst). */
class PksSeeder extends Seeder
{
    public function run(): void
    {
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
            ]);
        }
    }
}
