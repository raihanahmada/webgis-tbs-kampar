<?php

namespace Database\Seeders;

use App\Models\Pengiriman;
use App\Models\Pks;
use App\Models\User;
use App\Services\Geo;
use App\Services\MutuTbs;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Akun uji (kata sandi semua: password) dan contoh riwayat pengiriman.
     */
    public function run(): void
    {
        $this->call(PksSeeder::class);

        $admin = User::factory()->create([
            'name' => 'Admin RAM Mitra', 'email' => 'admin@ram.test', 'role' => User::ADMIN_RAM,
        ]);
        $supir = collect([
            ['Pak Andi', 'andi@ram.test', 'BM 8123 TA'],
            ['Pak Rudi', 'rudi@ram.test', 'BM 9471 KB'],
            ['Pak Joko', 'joko@ram.test', 'BM 8820 RF'],
        ])->map(fn ($s) => User::factory()->create([
            'name' => $s[0], 'email' => $s[1], 'role' => User::SUPIR, 'plat' => $s[2],
        ]));

        $now = Carbon::now();
        $contoh = [
            // [supir, id_pks, jam panen sebelum berangkat, mulai (jam lalu), status]
            [0, 'PO1000007605', 6.0, 26.0, 'tiba'],
            [1, 'PO1000004400', 15.0, 25.0, 'tiba'],
            [2, 'PO1000014590', 3.0, 7.0, 'tiba'],
            [0, 'PO1000001062', 23.5, 5.0, 'tiba'],
            [1, 'PO1000014590', 9.0, 0.3, 'berangkat'],
            [2, 'PO1000007605', 5.0, 0.05, 'menunggu'],
        ];

        foreach ($contoh as [$i, $idPks, $umurAwal, $jamLalu, $status]) {
            $pks = Pks::find($idPks);
            $berangkat = $now->copy()->subMinutes((int) ($jamLalu * 60));
            $data = [
                'admin_id' => $admin->id,
                'supir_id' => $supir[$i]->id,
                'pks_id' => $idPks,
                'plat' => $supir[$i]->plat,
                'tonase' => [7.5, 8.2, 6.0][$i],
                'waktu_panen' => $berangkat->copy()->subMinutes((int) ($umurAwal * 60)),
                'estimasi_menit' => $pks->waktu_menit,
                'status' => $status,
                'dikirim_at' => $berangkat->copy()->subMinutes(15),
            ];

            if ($status !== Pengiriman::MENUNGGU) {
                $data += ['berangkat_at' => $berangkat, 'berangkat_lat' => 0.640, 'berangkat_lng' => 101.020];
            }
            if ($status === Pengiriman::TIBA) {
                // durasi nyata dibuat sedikit berbeda dari estimasi model
                $tiba = $berangkat->copy()->addSeconds((int) ($pks->waktu_menit * 60 * [1.12, 0.95, 1.2, 1.05][count(Pengiriman::all()) % 4]));
                $umur = MutuTbs::umurJam($data['waktu_panen'], $tiba);
                $data += [
                    'tiba_at' => $tiba,
                    'tiba_lat' => $pks->lat + 0.0012,
                    'tiba_lng' => $pks->lng,
                    'jarak_tiba_km' => round(Geo::km($pks->lat + 0.0012, $pks->lng, $pks->lat, $pks->lng), 2),
                    'umur_jam' => round($umur, 2),
                    'alb' => MutuTbs::alb($umur),
                    'status_mutu' => MutuTbs::status($umur),
                ];
            }

            Pengiriman::create($data);
        }
    }
}
