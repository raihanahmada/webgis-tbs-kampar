<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengiriman;
use App\Models\Pks;
use App\Models\User;
use App\Services\MutuTbs;
use App\Services\NotifikasiPush;
use App\Services\Rekomendasi;
use App\Services\ServiceArea;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Admin RAM mengisi data keberangkatan. Lokasi RAM diambil dari GPS HP admin,
 * sistem merekomendasikan PKS dari zona service area, lalu tugas dikirim ke HP supir.
 */
class KirimController extends Controller
{
    public function create(Request $request)
    {
        $supirs = User::where('role', User::SUPIR)->orderBy('name')->get();
        $rekomendasi = null;
        $input = null;

        if ($request->has('cari')) {
            $input = $request->validate($this->aturanMuatan(), $this->pesan());
            $rekomendasi = Rekomendasi::untuk(
                (float) $input['lat'], (float) $input['lng'],
                Carbon::parse($input['waktu_panen']), (int) $input['fraksi'], now(),
            )->take(config('tbs.jumlah_rekomendasi'));
        }

        return view('admin.kirim', [
            'supirs' => $supirs,
            'input' => $input,
            'rekomendasi' => $rekomendasi,
            'umurSekarang' => $input ? MutuTbs::umurJam(Carbon::parse($input['waktu_panen']), now()) : null,
            'simulasi' => config('tbs.simulasi_lokasi'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->aturanMuatan() + [
            'pks_id' => ['required', 'exists:pks,id_pks'],
        ], $this->pesan() + ['pks_id.required' => 'Pilih salah satu PKS tujuan.']);

        // zona dihitung ulang di server, tidak mempercayai nilai dari browser
        $zona = ServiceArea::zonaUntuk((float) $data['lat'], (float) $data['lng'])[$data['pks_id']] ?? null;
        if (! $zona) {
            throw ValidationException::withMessages(['pks_id' => 'PKS ini di luar jangkauan 240 menit dari lokasi RAM.']);
        }

        $pks = Pks::findOrFail($data['pks_id']);

        $pengiriman = Pengiriman::create([
            'admin_id' => $request->user()->id,
            'supir_id' => $data['supir_id'],
            'pks_id' => $pks->id_pks,
            'plat' => $data['plat'],
            'tonase' => $data['tonase'],
            'waktu_panen' => Carbon::parse($data['waktu_panen']),
            'fraksi' => $data['fraksi'],
            'asal_lat' => $data['lat'],
            'asal_lng' => $data['lng'],
            'asal_akurasi_m' => isset($data['akurasi']) ? (int) round($data['akurasi']) : null,
            'estimasi_dari_menit' => $zona['dari'],
            'estimasi_menit' => $zona['sampai'],
            'status' => Pengiriman::MENUNGGU,
            'dikirim_at' => now(),
        ]);

        NotifikasiPush::tugasBaru($pengiriman);

        return redirect()->route('admin.kirim.terkirim', $pengiriman);
    }

    public function terkirim(Pengiriman $pengiriman)
    {
        return view('admin.terkirim', ['p' => $pengiriman->load('pks', 'supir')]);
    }

    private function aturanMuatan(): array
    {
        return [
            'supir_id' => ['required', Rule::exists('users', 'id')->where('role', User::SUPIR)],
            'plat' => ['required', 'string', 'max:20'],
            'tonase' => ['required', 'numeric', 'gt:0', 'max:40'],
            'waktu_panen' => ['required', 'date', 'before_or_equal:now'],
            'fraksi' => ['required', 'integer', 'between:1,3'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'akurasi' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    private function pesan(): array
    {
        return [
            'lat.required' => 'Lokasi RAM belum terbaca. Izinkan akses lokasi di browser lalu tekan "Ambil lokasi".',
            'waktu_panen.before_or_equal' => 'Waktu panen tidak boleh di masa depan.',
        ];
    }
}
