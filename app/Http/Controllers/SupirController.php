<?php

namespace App\Http\Controllers;

use App\Models\Pengiriman;
use App\Services\Geo;
use App\Services\MutuTbs;
use Illuminate\Http\Request;

/** Supir menerima tugas, lalu mengonfirmasi berangkat dan tiba dari HP. */
class SupirController extends Controller
{
    public function index(Request $request)
    {
        $supir = $request->user();

        return view('supir.index', [
            'aktif' => $supir->tugas()->with('pks')
                ->whereIn('status', [Pengiriman::MENUNGGU, Pengiriman::BERANGKAT])
                ->latest('dikirim_at')->get(),
            'riwayat' => $supir->tugas()->with('pks')
                ->where('status', Pengiriman::TIBA)->whereDate('tiba_at', today())
                ->latest('tiba_at')->get(),
        ]);
    }

    /** Dipanggil berkala oleh halaman supir untuk memunculkan notifikasi tugas baru. */
    public function cek(Request $request)
    {
        $baru = $request->user()->tugas()->with('pks')->where('status', Pengiriman::MENUNGGU)->latest('dikirim_at')->first();

        return response()->json([
            'menunggu' => $request->user()->tugas()->where('status', Pengiriman::MENUNGGU)->count(),
            'terbaru' => $baru ? [
                'id' => $baru->id,
                'pesan' => "{$baru->plat}, ".rtrim(rtrim(number_format($baru->tonase, 2, ',', ''), '0'), ',')." ton ke {$baru->pks->label}",
                'url' => route('supir.show', $baru),
            ] : null,
        ]);
    }

    public function show(Request $request, Pengiriman $pengiriman)
    {
        $this->milikSupir($request, $pengiriman);
        $pengiriman->load('pks');
        $mulai = $pengiriman->berangkat_at ?? now();
        $umur = MutuTbs::umurJam($pengiriman->waktu_panen, $mulai) + $pengiriman->estimasi_menit / 60;

        return view('supir.show', [
            'p' => $pengiriman,
            'perkiraanUmur' => $umur,
            'perkiraanStatus' => MutuTbs::status($umur),
            'simulasi' => config('tbs.simulasi_lokasi'),
        ]);
    }

    public function berangkat(Request $request, Pengiriman $pengiriman)
    {
        $this->milikSupir($request, $pengiriman);
        abort_unless($pengiriman->status === Pengiriman::MENUNGGU, 409, 'Tugas ini sudah dikonfirmasi berangkat.');

        // lokasi boleh kosong bila izin GPS ditolak; waktu berangkat tetap tercatat
        $lokasi = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $pengiriman->update([
            'status' => Pengiriman::BERANGKAT,
            'berangkat_at' => now(),
            'berangkat_lat' => $lokasi['lat'] ?? null,
            'berangkat_lng' => $lokasi['lng'] ?? null,
        ]);

        return redirect()->route('supir.show', $pengiriman)->with('pesan', 'Berangkat tercatat. Hati-hati di jalan.');
    }

    public function tiba(Request $request, Pengiriman $pengiriman)
    {
        $this->milikSupir($request, $pengiriman);
        abort_unless($pengiriman->status === Pengiriman::BERANGKAT, 409, 'Tugas ini belum berangkat atau sudah tiba.');

        $lokasi = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ], ['lat.required' => 'Lokasi HP tidak terbaca. Aktifkan GPS lalu coba lagi.']);

        $pks = $pengiriman->pks;
        $jarak = Geo::km($lokasi['lat'], $lokasi['lng'], $pks->lat, $pks->lng);
        $radius = config('tbs.radius_tiba_km');

        if ($jarak > $radius) {
            return back()->withErrors([
                'lokasi' => 'Posisi HP '.number_format($jarak, 1, ',', '.')." km dari {$pks->label}. Konfirmasi tiba hanya bisa dalam radius ".number_format($radius, 1, ',', '.').' km dari PKS tujuan.',
            ]);
        }

        $tiba = now();
        $umur = MutuTbs::umurJam($pengiriman->waktu_panen, $tiba);

        $pengiriman->update([
            'status' => Pengiriman::TIBA,
            'tiba_at' => $tiba,
            'tiba_lat' => $lokasi['lat'],
            'tiba_lng' => $lokasi['lng'],
            'jarak_tiba_km' => round($jarak, 2),
            'umur_jam' => round($umur, 2),
            'alb' => MutuTbs::alb($umur),
            'status_mutu' => MutuTbs::status($umur),
        ]);

        return redirect()->route('supir.show', $pengiriman);
    }

    private function milikSupir(Request $request, Pengiriman $pengiriman): void
    {
        abort_unless($pengiriman->supir_id === $request->user()->id, 403, 'Tugas ini milik supir lain.');
    }
}
