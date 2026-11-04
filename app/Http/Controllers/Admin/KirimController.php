<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengiriman;
use App\Models\Pks;
use App\Models\User;
use App\Services\DataSpasial;
use App\Services\MutuTbs;
use App\Services\Rekomendasi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Admin RAM mengisi data keberangkatan, memilih PKS, lalu mengirim tugas ke supir. */
class KirimController extends Controller
{
    public function create(Request $request)
    {
        $supirs = User::where('role', User::SUPIR)->orderBy('name')->get();
        $rekomendasi = null;
        $input = null;

        if ($request->has('cari')) {
            $input = $request->validate($this->aturanMuatan());
            $rekomendasi = Rekomendasi::untuk(Carbon::parse($input['waktu_panen']), now())
                ->take(config('tbs.jumlah_rekomendasi'));
        }

        return view('admin.kirim', [
            'supirs' => $supirs,
            'input' => $input,
            'rekomendasi' => $rekomendasi,
            'umurSekarang' => $input ? MutuTbs::umurJam(Carbon::parse($input['waktu_panen']), now()) : null,
            'ram' => DataSpasial::ram(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->aturanMuatan() + [
            'pks_id' => ['required', 'exists:pks,id_pks'],
        ], ['pks_id.required' => 'Pilih salah satu PKS tujuan.']);

        $pks = Pks::findOrFail($data['pks_id']);
        $supir = User::findOrFail($data['supir_id']);

        $pengiriman = Pengiriman::create([
            'admin_id' => $request->user()->id,
            'supir_id' => $supir->id,
            'pks_id' => $pks->id_pks,
            'plat' => $data['plat'],
            'tonase' => $data['tonase'],
            'waktu_panen' => Carbon::parse($data['waktu_panen']),
            'estimasi_menit' => $pks->waktu_menit,
            'status' => Pengiriman::MENUNGGU,
            'dikirim_at' => now(),
        ]);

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
        ];
    }
}
