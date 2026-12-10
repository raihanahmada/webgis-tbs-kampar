<?php

namespace Database\Seeders;

use App\Models\Pengiriman;
use App\Models\User;
use App\Services\Geo;
use App\Services\MutuTbs;
use App\Services\Rekomendasi;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /** Titik asal contoh (dummy) di Kec. Tapung, dipakai sampai lokasi RAM mitra diketahui. */
    private const ASAL = [0.5380, 101.2010];

    /**
     * Akun uji (kata sandi semua: password) dan contoh riwayat pengiriman.
     * PKS tujuan contoh diambil dari rekomendasi service area untuk titik ASAL.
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

        [$lat, $lng] = self::ASAL;
        $now = Carbon::now();
        $rek = Rekomendasi::untuk($lat, $lng, $now, 2, $now)->values();
        if ($rek->count() < 13) {
            throw new \RuntimeException('Titik ASAL seeder harus masuk zona minimal 13 PKS.');
        }

        $contoh = [
            // [supir, peringkat PKS, fraksi, jam panen sebelum berangkat, mulai (jam lalu), status, faktor durasi nyata,
            //  menit dari tiba sampai muatan dibongkar (data contoh)]
            // peringkat dipilih agar zona bervariasi (0-30, 30-60, 60-90 menit untuk titik ASAL)
            [0, 0, 2, 6.0, 26.0, 'tiba', 0.95, 40],
            [1, 5, 3, 15.0, 25.0, 'tiba', 1.10, 75],
            [2, 1, 2, 3.0, 7.0, 'tiba', 0.80, 30],
            [0, 12, 2, 23.0, 5.0, 'tiba', 1.35, 55],
            [1, 6, 1, 9.0, 0.3, 'berangkat', 1.0, null],
            [2, 2, 2, 5.0, 0.05, 'menunggu', 1.0, null],
        ];

        foreach ($contoh as [$i, $peringkat, $fraksi, $umurAwal, $jamLalu, $status, $faktor, $bongkarMenit]) {
            $r = $rek[$peringkat];
            $pks = $r['pks'];
            $berangkat = $now->copy()->subMinutes((int) ($jamLalu * 60));
            $data = [
                'admin_id' => $admin->id,
                'supir_id' => $supir[$i]->id,
                'pks_id' => $pks->id_pks,
                'plat' => $supir[$i]->plat,
                'tonase' => [7.5, 8.2, 6.0][$i],
                'waktu_panen' => $berangkat->copy()->subMinutes((int) ($umurAwal * 60)),
                'fraksi' => $fraksi,
                'asal_lat' => $lat,
                'asal_lng' => $lng,
                'asal_akurasi_m' => 12,
                'estimasi_dari_menit' => $r['dari'],
                'estimasi_menit' => $r['menit'],
                'status' => $status,
                'dikirim_at' => $berangkat->copy()->subMinutes(15),
            ];

            if ($status !== Pengiriman::MENUNGGU) {
                $data += ['berangkat_at' => $berangkat, 'berangkat_lat' => $lat + 0.0003, 'berangkat_lng' => $lng];
            }
            if ($status === Pengiriman::TIBA) {
                // durasi nyata dibuat berbeda dari tengah zona agar rekap MAE/MAPE punya isi
                $tiba = $berangkat->copy()->addSeconds((int) (($r['dari'] + $r['menit']) / 2 * 60 * $faktor));
                $nilai = MutuTbs::nilai(MutuTbs::umurJam($data['waktu_panen'], $tiba), $fraksi);
                $data += [
                    'tiba_at' => $tiba,
                    'tiba_lat' => $pks->lat + 0.0012,
                    'tiba_lng' => $pks->lng,
                    'jarak_tiba_km' => round(Geo::km($pks->lat + 0.0012, $pks->lng, $pks->lat, $pks->lng), 2),
                    'umur_jam' => round($nilai['umur'], 2),
                    'alb' => $nilai['alb'],
                    'status_mutu' => $nilai['status'],
                ];

                if ($bongkarMenit !== null) {
                    $bongkar = $tiba->copy()->addMinutes($bongkarMenit);
                    $nilaiBongkar = MutuTbs::nilai(MutuTbs::umurJam($data['waktu_panen'], $bongkar), $fraksi);
                    $data += [
                        'bongkar_at' => $bongkar,
                        'umur_bongkar_jam' => round($nilaiBongkar['umur'], 2),
                        'alb_bongkar' => $nilaiBongkar['alb'],
                        'status_mutu_bongkar' => $nilaiBongkar['status'],
                    ];
                }
            }

            Pengiriman::create($data);
        }
    }
}
