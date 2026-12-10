<?php

namespace App\Http\Controllers;

use App\Models\LanggananPush;
use App\Models\Pengiriman;
use App\Services\Geo;
use App\Services\MutuTbs;
use App\Support\Format;
use Illuminate\Http\Request;

/** Supir menerima tugas, lalu mengonfirmasi berangkat, tiba, dan muatan selesai dibongkar dari HP. */
class SupirController extends Controller
{
    public function index(Request $request)
    {
        $supir = $request->user();

        return view('supir.index', [
            // tugas aktif: belum berangkat, dalam perjalanan, atau sudah tiba tetapi belum dibongkar
            'aktif' => $supir->tugas()->with('pks')
                ->where(fn ($q) => $q->whereIn('status', [Pengiriman::MENUNGGU, Pengiriman::BERANGKAT])
                    ->orWhere(fn ($q) => $q->where('status', Pengiriman::TIBA)->whereNull('bongkar_at')))
                ->latest('dikirim_at')->get(),
            'riwayat' => $supir->tugas()->with('pks')
                ->where('status', Pengiriman::TIBA)->whereDate('bongkar_at', today())
                ->latest('bongkar_at')->get(),
        ]);
    }

    /** Dipanggil berkala oleh halaman supir untuk memunculkan notifikasi tugas baru. */
    /** Simpan langganan Web Push dari HP supir (dipanggil otomatis setelah izin notifikasi diberikan). */
    public function langganan(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'starts_with:https://', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ]);

        LanggananPush::updateOrCreate(
            ['endpoint_hash' => hash('sha256', $data['endpoint'])],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $data['endpoint'],
                'p256dh' => $data['keys']['p256dh'],
                'auth' => $data['keys']['auth'],
            ],
        );

        return response()->json(['ok' => true]);
    }

    public function cek(Request $request)
    {
        $baru = $request->user()->tugas()->with('pks')->where('status', Pengiriman::MENUNGGU)->latest('dikirim_at')->first();

        return response()->json([
            'menunggu' => $request->user()->tugas()->where('status', Pengiriman::MENUNGGU)->count(),
            'terbaru' => $baru ? [
                'id' => $baru->id,
                'pesan' => "{$baru->plat}, ".Format::angka($baru->tonase, 2)." ton ke {$baru->pks->label}",
                'url' => route('supir.show', $baru),
            ] : null,
        ]);
    }

    public function show(Request $request, Pengiriman $pengiriman)
    {
        $this->milikSupir($request, $pengiriman);
        $pengiriman->load('pks');

        return view('supir.show', [
            'p' => $pengiriman,
            'perkiraan' => $pengiriman->perkiraanMutu(),
            'simulasi' => config('tbs.simulasi_lokasi'),
        ]);
    }

    public function berangkat(Request $request, Pengiriman $pengiriman)
    {
        $this->milikSupir($request, $pengiriman);
        abort_unless($pengiriman->status === Pengiriman::MENUNGGU, 409, 'Tugas ini sudah dikonfirmasi berangkat.');

        // lokasi boleh kosong bila izin GPS ditolak; waktu berangkat tetap tercatat (jam server)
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
                'lokasi' => 'Posisi HP '.Format::angka($jarak)." km dari {$pks->label}. Konfirmasi tiba hanya bisa dalam radius ".Format::angka($radius).' km dari PKS tujuan.',
            ]);
        }

        $tiba = now();
        $nilai = MutuTbs::nilai(MutuTbs::umurJam($pengiriman->waktu_panen, $tiba), $pengiriman->fraksi);

        $pengiriman->update([
            'status' => Pengiriman::TIBA,
            'tiba_at' => $tiba,
            'tiba_lat' => $lokasi['lat'],
            'tiba_lng' => $lokasi['lng'],
            'jarak_tiba_km' => round($jarak, 2),
            'umur_jam' => round($nilai['umur'], 2),
            'alb' => $nilai['alb'],
            'status_mutu' => $nilai['status'],
        ]);

        return redirect()->route('supir.show', $pengiriman)->with('pesan', 'Tiba tercatat. Tekan "Muatan sudah dibongkar" setelah muatan selesai diturunkan.');
    }

    /** Muatan selesai dibongkar di PKS: umur TBS, ALB, dan status mutu dihitung ulang sampai jam bongkar. */
    public function bongkar(Request $request, Pengiriman $pengiriman)
    {
        $this->milikSupir($request, $pengiriman);
        abort_unless($pengiriman->menungguBongkar(), 409, 'Tugas ini belum tiba atau sudah dibongkar.');

        $bongkar = now();
        $nilai = MutuTbs::nilai(MutuTbs::umurJam($pengiriman->waktu_panen, $bongkar), $pengiriman->fraksi);

        $pengiriman->update([
            'bongkar_at' => $bongkar,
            'umur_bongkar_jam' => round($nilai['umur'], 2),
            'alb_bongkar' => $nilai['alb'],
            'status_mutu_bongkar' => $nilai['status'],
        ]);

        return redirect()->route('supir.show', $pengiriman)->with('pesan', 'Muatan sudah dibongkar. Tugas selesai.');
    }

    private function milikSupir(Request $request, Pengiriman $pengiriman): void
    {
        abort_unless($pengiriman->supir_id === $request->user()->id, 403, 'Tugas ini milik supir lain.');
    }
}
