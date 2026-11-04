<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengiriman;
use App\Services\MutuTbs;

/** Admin RAM memantau tugas yang menunggu supir, yang sedang jalan, dan yang sudah tiba hari ini. */
class MonitoringController extends Controller
{
    public function index()
    {
        $aktif = Pengiriman::with('pks', 'supir')
            ->whereIn('status', [Pengiriman::MENUNGGU, Pengiriman::BERANGKAT])
            ->orderBy('dikirim_at')
            ->get()
            ->map(function (Pengiriman $p) {
                // umur TBS saat tiba = umur saat berangkat (atau sekarang jika belum berangkat) + estimasi model
                $mulai = $p->berangkat_at ?? now();
                $umur = MutuTbs::umurJam($p->waktu_panen, $mulai) + $p->estimasi_menit / 60;
                $p->setAttribute('perkiraan_umur', $umur);
                $p->setAttribute('perkiraan_status', MutuTbs::status($umur));

                return $p;
            });

        $tiba = Pengiriman::with('pks', 'supir')
            ->where('status', Pengiriman::TIBA)
            ->whereDate('tiba_at', today())
            ->latest('tiba_at')
            ->get();

        return view('admin.monitoring', [
            'aktif' => $aktif,
            'tiba' => $tiba,
            'nTunggu' => $aktif->where('status', Pengiriman::MENUNGGU)->count(),
            'nJalan' => $aktif->where('status', Pengiriman::BERANGKAT)->count(),
            'tujuanAktif' => $aktif->pluck('pks_id')->unique()->values(),
        ]);
    }
}
