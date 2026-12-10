<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengiriman;

/** Admin RAM memantau tugas yang menunggu supir, yang sedang jalan, yang menunggu bongkar, dan yang sudah tiba hari ini. */
class MonitoringController extends Controller
{
    public function index()
    {
        $aktif = Pengiriman::with('pks', 'supir')
            ->where(fn ($q) => $q->whereIn('status', [Pengiriman::MENUNGGU, Pengiriman::BERANGKAT])
                ->orWhere(fn ($q) => $q->where('status', Pengiriman::TIBA)->whereNull('bongkar_at')))
            ->orderBy('dikirim_at')
            ->get()
            ->each(fn (Pengiriman $p) => $p->setAttribute('perkiraan', $p->perkiraanMutu()));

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
            'nBongkar' => $aktif->where('status', Pengiriman::TIBA)->count(),
            // garis asal → PKS untuk peta (tanpa posisi live)
            'garis' => $aktif->filter(fn ($p) => $p->titikAsal())->map(fn ($p) => [
                'asal' => $p->titikAsal(),
                'pks' => $p->pks_id,
                'label' => $p->plat.' · '.$p->supir->name,
                'jalan' => $p->status !== Pengiriman::MENUNGGU,
                'status' => $p->perkiraan['status'],
            ])->values(),
        ]);
    }
}
