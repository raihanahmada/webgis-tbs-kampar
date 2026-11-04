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

        return view('admin.rekap', [
            'filter' => $filter,
            'rows' => $rows,
            'supirs' => User::where('role', User::SUPIR)->orderBy('name')->get(),
            'jumlah' => $rows->countBy('status_mutu'),
            // selisih model vs nyata, dasar MAE dan MAPE
            'mae' => $rows->avg(fn ($p) => abs($p->durasiMenit() - $p->estimasi_menit)),
            'mape' => $rows->avg(fn ($p) => abs($p->durasiMenit() - $p->estimasi_menit) / max($p->durasiMenit(), 0.1) * 100),
        ]);
    }

    /** CSV berpemisah titik koma (format Excel Indonesia), dengan BOM UTF-8. */
    public function ekspor(Request $request)
    {
        [$filter, $rows] = $this->data($request);
        $nama = 'rekap_pengiriman_'.$filter['dari'].'_'.$filter['sampai'].'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'Plat', 'Supir', 'PKS tujuan', 'Tonase (ton)', 'Berangkat', 'Tiba',
                'Durasi nyata (menit)', 'Estimasi model (menit)', 'Umur TBS (jam)', 'Kenaikan ALB (%)', 'Status',
                'Jarak tiba ke PKS (km)'], ';');
            foreach ($rows as $p) {
                fputcsv($out, [
                    $p->tiba_at->format('d/m/Y'), $p->plat, $p->supir->name, $p->pks->label,
                    Format::angka($p->tonase, 2), $p->berangkat_at->format('H:i'), $p->tiba_at->format('H:i'),
                    Format::angka($p->durasiMenit()), Format::angka($p->estimasi_menit),
                    Format::angka($p->umur_jam, 2), Format::angka($p->alb, 3), $p->status_mutu,
                    Format::angka($p->jarak_tiba_km, 2),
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
            ->when($filter['status'], fn ($q, $s) => $q->where('status_mutu', $s))
            ->latest('tiba_at')
            ->get();

        return [$filter, $rows];
    }
}
