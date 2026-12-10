<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengiriman;
use App\Models\User;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Rekap pengiriman yang sudah tiba, beserta ekspor untuk Excel. */
class RekapController extends Controller
{
    public function index(Request $request)
    {
        [$filter, $rows] = $this->data($request);
        // perjalanan di bawah 5 menit tidak wajar (tombol Tiba ditekan tak lama setelah Berangkat, atau uji coba);
        // tidak dihitung di ketepatan model karena MAPE membagi dengan durasi nyata
        $uji = $rows->filter(fn ($p) => $p->durasiMenit() >= 5);

        return view('admin.rekap', [
            'filter' => $filter,
            'rows' => $rows,
            'supirs' => User::where('role', User::SUPIR)->orderBy('name')->get(),
            'jumlah' => $rows->countBy(fn ($p) => $p->statusMutuAkhir()),
            // selisih durasi nyata vs tengah zona service area, dasar MAE dan MAPE
            'uji' => $uji->count(),
            'mae' => $uji->avg(fn ($p) => abs($p->durasiMenit() - $p->estimasiTengah())),
            'mape' => $uji->avg(fn ($p) => abs($p->durasiMenit() - $p->estimasiTengah()) / $p->durasiMenit() * 100),
            // persentase perjalanan yang durasinya masuk rentang zona
            'tepatRentang' => $uji->isEmpty() ? null : $uji->filter(fn ($p) => $p->dalamRentang())->count() / $uji->count() * 100,
        ]);
    }

    /** CSV berpemisah titik koma (format Excel Indonesia), dengan BOM UTF-8. */
    public function ekspor(Request $request)
    {
        [$filter, $rows] = $this->data($request);
        // perjalanan di bawah 5 menit tidak wajar (tombol Tiba ditekan tak lama setelah Berangkat, atau uji coba);
        // tidak dihitung di ketepatan model karena MAPE membagi dengan durasi nyata
        $uji = $rows->filter(fn ($p) => $p->durasiMenit() >= 5);
        $nama = 'rekap_pengiriman_'.$filter['dari'].'_'.$filter['sampai'].'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'Plat', 'Supir', 'PKS tujuan', 'Tonase (ton)', 'Fraksi', 'Waktu panen',
                'Lat asal', 'Lng asal', 'Berangkat', 'Tiba', 'Durasi nyata (menit)', 'Zona estimasi (menit)',
                'Masuk rentang', 'Umur TBS saat tiba (jam)', 'Estimasi ALB saat tiba (%)', 'Status saat tiba', 'Jarak tiba ke PKS (km)',
                'Dibongkar', 'Umur TBS saat bongkar (jam)', 'Estimasi ALB saat bongkar (%)', 'Status saat bongkar'], ';');
            foreach ($rows as $p) {
                fputcsv($out, [
                    $p->tiba_at->format('d/m/Y'), $p->plat, $p->supir->name, $p->pks->label,
                    Format::angka($p->tonase, 2), $p->fraksi, $p->waktu_panen->format('d/m/Y H:i'),
                    Format::angka($p->asal_lat, 6), Format::angka($p->asal_lng, 6),
                    $p->berangkat_at->format('H:i'), $p->tiba_at->format('H:i'),
                    Format::angka($p->durasiMenit()), $p->rentangEstimasi(), $p->dalamRentang() ? 'Ya' : 'Tidak',
                    Format::angka($p->umur_jam, 2), Format::angka($p->alb, 2), $p->status_mutu,
                    Format::angka($p->jarak_tiba_km, 2),
                    $p->bongkar_at?->format('H:i') ?? 'belum', Format::angka($p->umur_bongkar_jam, 2),
                    Format::angka($p->alb_bongkar, 2), $p->status_mutu_bongkar,
                ], ';');
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function data(Request $request): array
    {
        $filter = [
            'dari' => $request->input('dari', today()->subDays(6)->toDateString()),
            'sampai' => $request->input('sampai', today()->toDateString()),
            'supir_id' => $request->input('supir_id'),
            'status' => $request->input('status'),
        ];

        $rows = Pengiriman::with('pks', 'supir')
            ->where('status', Pengiriman::TIBA)
            ->whereBetween('tiba_at', [Carbon::parse($filter['dari'])->startOfDay(), Carbon::parse($filter['sampai'])->endOfDay()])
            ->when($filter['supir_id'], fn ($q, $id) => $q->where('supir_id', $id))
            // filter status memakai status akhir: saat bongkar, atau saat tiba bila belum dibongkar
            ->when($filter['status'], fn ($q, $s) => $q->where(fn ($q) => $q->where('status_mutu_bongkar', $s)
                ->orWhere(fn ($q) => $q->whereNull('status_mutu_bongkar')->where('status_mutu', $s))))
            ->latest('tiba_at')
            ->get();

        return [$filter, $rows];
    }
}
