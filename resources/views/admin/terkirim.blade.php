@extends('layouts.app')
@section('judul', 'Tugas terkirim · Admin RAM')
@use('App\Support\Format')

@section('isi')
<main class="halaman">
    <section class="utama">
        <div class="kartu kartu-sorot">
            <h2>Tugas terkirim ke HP {{ $p->supir->name }}</h2>
            <p style="margin: 0; line-height: 1.6" class="redup">
                {{ $p->plat }} · {{ Format::angka($p->tonase, 2) }} ton · tujuan <b>{{ $p->pks->label }}</b>
                (perkiraan {{ Format::angka($p->estimasi_menit, 0) }} menit).
                Status: <b>menunggu supir konfirmasi berangkat</b>.
            </p>
            <div class="baris" style="justify-content: flex-start">
                <a href="{{ route('admin.monitoring') }}" class="tombol">Buka monitoring</a>
                <a href="{{ route('admin.kirim') }}" class="tombol tombol-garis">Input pengiriman lain</a>
            </div>
        </div>
    </section>
    <aside class="samping">
        <div class="kartu">
            <h2>Rute ke PKS tujuan</h2>
            <div id="peta" class="peta peta-kecil" role="img" aria-label="Rute RAM mitra ke PKS tujuan"></div>
        </div>
    </aside>
</main>
@endsection

@push('skrip')
<script>PetaTBS.buat('peta', { pilih: @json($p->pks_id), fokus: 'pilih' });</script>
@endpush
