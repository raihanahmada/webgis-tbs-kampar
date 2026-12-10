@extends('layouts.app')
@section('judul', 'Tugas saya · Supir')
@use('App\Support\Format')

@section('isi')
<main class="hp">
    <h1>Tugas saya</h1>

    @include('supir._notif', ['muatUlangBilaBaru' => true])

    @forelse ($aktif as $p)
        <a href="{{ route('supir.show', $p) }}" class="kartu tugas-hp">
            <div class="baris">
                <b>{{ $p->pks->label }}</b>
                <span class="chip {{ $p->status === 'menunggu' ? 'chip-netral' : 'chip-jalan' }}">{{ ['menunggu' => 'Belum berangkat', 'berangkat' => 'Dalam perjalanan', 'tiba' => 'Menunggu bongkar'][$p->status] }}</span>
            </div>
            <span class="redup">{{ $p->plat }} · {{ Format::angka($p->tonase, 2) }} ton · zona {{ $p->rentangEstimasi() }} menit</span>
            <span class="redup kecil">Dikirim {{ $p->dikirim_at->format('H.i') }} · panen {{ $p->waktu_panen->format('d/m H.i') }}</span>
        </a>
    @empty
        <div class="kartu tengah">
            <b>Belum ada tugas</b>
            <span class="redup">Halaman ini mengecek tugas baru setiap {{ config('tbs.selang_cek_detik') }} detik.</span>
        </div>
    @endforelse

    @if ($riwayat->isNotEmpty())
        <h2>Selesai hari ini</h2>
        @foreach ($riwayat as $p)
            <a href="{{ route('supir.show', $p) }}" class="kartu tugas-hp">
                <div class="baris">
                    <b>{{ $p->pks->label }}</b>
                    <span class="{{ Format::chip($p->status_mutu_bongkar) }}">{{ $p->status_mutu_bongkar }}</span>
                </div>
                <span class="redup">Tiba {{ $p->tiba_at->format('H.i') }} · dibongkar {{ $p->bongkar_at->format('H.i') }} · umur TBS saat bongkar {{ Format::angka($p->umur_bongkar_jam) }} jam</span>
            </a>
        @endforeach
    @endif
</main>
@endsection
