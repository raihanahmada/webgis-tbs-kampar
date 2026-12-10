@extends('layouts.app')
@section('judul', 'Rekap · Admin RAM')
@use('App\Support\Format')

@section('isi')
<main class="halaman halaman-kolom">
    <form method="GET" action="{{ route('admin.rekap') }}" class="baris" style="align-items: flex-end">
        <div>
            <h1>Rekap pengiriman</h1>
            <span class="redup">Pengiriman yang sudah tiba di PKS</span>
        </div>
        <div class="filter">
            <label>Dari tanggal <input type="date" name="dari" value="{{ $filter['dari'] }}"></label>
            <label>Sampai <input type="date" name="sampai" value="{{ $filter['sampai'] }}"></label>
            <label>Supir
                <select name="supir_id">
                    <option value="">Semua supir</option>
                    @foreach ($supirs as $s)
                        <option value="{{ $s->id }}" @selected($filter['supir_id'] == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Status
                <select name="status">
                    <option value="">Semua status</option>
                    @foreach (['Hijau', 'Kuning', 'Merah'] as $st)
                        <option @selected($filter['status'] === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="tombol tombol-garis">Terapkan</button>
            <a href="{{ route('admin.rekap.ekspor', request()->query()) }}" class="tombol">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M5 21h14"/></svg>
                Ekspor Excel
            </a>
        </div>
    </form>

    <div class="grid-4">
        <div class="angka"><span>Pengiriman</span><b>{{ $rows->count() }}</b></div>
        <div class="angka hijau"><span>Hijau</span><b>{{ $jumlah['Hijau'] ?? 0 }}</b></div>
        <div class="angka kuning"><span>Kuning</span><b>{{ $jumlah['Kuning'] ?? 0 }}</b></div>
        <div class="angka merah"><span>Merah</span><b>{{ $jumlah['Merah'] ?? 0 }}</b></div>
    </div>

    <div class="kartu" style="padding: 8px">
        <p class="redup kecil geser">Geser tabel ke samping untuk melihat semua kolom.</p>
        <div class="tabel-wadah">
            <table style="min-width: 1240px">
                <thead>
                    <tr><th>Tanggal</th><th>Plat · supir</th><th>PKS tujuan</th><th>Tonase</th><th>Berangkat</th><th>Tiba</th><th>Durasi nyata</th><th>Zona estimasi</th><th>Dibongkar</th><th>Umur TBS (tiba → bongkar)</th><th>Estimasi ALB (tiba → bongkar)</th><th>Status akhir</th><th>Lokasi tiba</th></tr>
                </thead>
                <tbody>
                    @forelse ($rows as $p)
                        <tr>
                            <td>{{ $p->tiba_at->format('d/m/Y') }}</td>
                            <td><b>{{ $p->plat }}</b> · {{ $p->supir->name }}</td>
                            <td>{{ $p->pks->label }}</td>
                            <td>{{ Format::angka($p->tonase, 2) }} ton</td>
                            <td>{{ $p->berangkat_at->format('H.i') }}</td>
                            <td>{{ $p->tiba_at->format('H.i') }}</td>
                            <td>{{ Format::durasi($p->durasiMenit()) }}</td>
                            <td>{{ $p->rentangEstimasi() }} mnt @unless ($p->dalamRentang()) <span class="telat">di luar</span> @endunless</td>
                            @include('admin._kolom_bongkar', ['p' => $p])
                            <td>Sesuai · {{ Format::angka($p->jarak_tiba_km, 1) }} km</td>
                        </tr>
                    @empty
                        <tr><td colspan="13" class="redup" style="text-align: center">Tidak ada pengiriman pada rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($uji > 0)
        <p class="redup" style="margin: 0">
            Ketepatan model pada {{ $uji }} pengiriman (durasi minimal 5 menit): {{ Format::angka($tepatRentang, 0) }}% durasi nyata masuk rentang zona,
            MAE {{ Format::angka($mae) }} menit, MAPE {{ Format::angka($mape) }}% (dibanding tengah zona service area).
        </p>
    @endif
    @if ($rows->isNotEmpty())
        <p class="redup kecil" style="margin: 0">Status akhir memakai umur TBS saat muatan dibongkar; untuk truk yang belum dibongkar memakai umur saat tiba.</p>
    @endif
</main>
@endsection
