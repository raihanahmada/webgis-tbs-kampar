@extends('layouts.app')
@section('judul', 'Monitoring · Admin RAM')
@use('App\Support\Format')

@section('isi')
<main class="halaman">
    <section class="utama">
        <div class="grid-4">
            <div class="angka"><span>Menunggu supir berangkat</span><b>{{ $nTunggu }}</b></div>
            <div class="angka"><span>Dalam perjalanan</span><b>{{ $nJalan }}</b></div>
            <div class="angka"><span>Menunggu bongkar di PKS</span><b>{{ $nBongkar }}</b></div>
            <div class="angka"><span>Tiba hari ini</span><b>{{ $tiba->count() }}</b></div>
        </div>

        <div class="kartu">
            <div class="baris">
                <h2>Pengiriman aktif</h2>
                <span class="redup kecil">Halaman diperbarui otomatis tiap 30 detik</span>
            </div>
            @forelse ($aktif as $p)
                @php($jalan = $p->status === \App\Models\Pengiriman::BERANGKAT)
                @php($bongkar = $p->menungguBongkar())
                @php($lewat = $jalan ? (int) floor($p->berangkat_at->diffInMinutes(now()) - $p->estimasi_menit) : 0)
                <div class="tugas">
                    <div style="flex: 1 1 220px">
                        <b>{{ $p->plat }} · {{ $p->supir->name }}</b>
                        <span class="redup kecil">Tujuan {{ $p->pks->label }} · {{ Format::angka($p->tonase, 2) }} ton · fraksi {{ $p->fraksi }}</span>
                    </div>
                    <div style="flex: 0 1 180px">
                        @if ($bongkar)
                            <span class="chip chip-jalan" style="align-self: flex-start">Menunggu bongkar</span>
                            <span class="redup kecil">tiba {{ $p->tiba_at->format('H.i') }} di PKS</span>
                        @else
                            <span class="chip {{ $jalan ? 'chip-jalan' : 'chip-netral' }}" style="align-self: flex-start">{{ $jalan ? 'Dalam perjalanan' : 'Menunggu supir berangkat' }}</span>
                            <span class="redup kecil">{{ $jalan ? 'berangkat '.$p->berangkat_at->format('H.i') : 'dikirim '.$p->dikirim_at->format('H.i').' ke HP supir' }}</span>
                        @endif
                    </div>
                    <div class="info" style="flex: 0 1 120px">{{ $bongkar ? 'Menunggu bongkar' : 'Waktu berjalan' }}
                        @if ($bongkar) <span class="timer" data-timer="{{ $p->tiba_at->toIso8601String() }}"></span>
                        @elseif ($jalan) <span class="timer" data-timer="{{ $p->berangkat_at->toIso8601String() }}"></span>
                        @else <span class="timer">--:--:--</span> @endif
                    </div>
                    <div class="info" style="flex: 0 1 150px">{{ $bongkar ? 'Perjalanan' : 'Perkiraan tiba' }}
                        @if ($bongkar)
                            <b>{{ Format::durasi($p->durasiMenit()) }}</b>
                            <span class="redup kecil">zona {{ $p->rentangEstimasi() }} mnt</span>
                        @else
                            <b>{{ $jalan ? 'paling lambat '.$p->perkiraanTiba()->format('H.i') : $p->rentangEstimasi().' mnt setelah berangkat' }}</b>
                            @if ($lewat > 0) <span class="telat">lewat perkiraan {{ $lewat }} mnt</span> @endif
                        @endif
                    </div>
                    <div class="info" style="flex: 0 1 150px">{{ $bongkar ? 'Umur TBS sekarang' : 'Saat tiba (perkiraan)' }}
                        <span class="{{ Format::chip($p->perkiraan['status']) }}" style="align-self: flex-start">{{ $bongkar ? '' : '≤ ' }}{{ Format::angka($p->perkiraan['umur']) }} jam · ALB {{ Format::angka($p->perkiraan['alb'], 2) }}%</span>
                    </div>
                </div>
            @empty
                <p class="redup" style="text-align: center; padding: 16px; margin: 0">Tidak ada pengiriman aktif.</p>
            @endforelse
            <p class="redup kecil" style="margin: 0">Waktu berangkat, tiba, dan bongkar dikonfirmasi supir dari HP-nya. Perjalanan tidak dilacak.</p>
        </div>

        <div class="kartu">
            <h2>Tiba hari ini</h2>
            <div class="tabel-wadah">
                <table>
                    <thead>
                        <tr><th>Plat · supir</th><th>PKS tujuan</th><th>Berangkat</th><th>Tiba</th><th>Durasi</th><th>Zona estimasi</th><th>Dibongkar</th><th>Umur TBS (tiba → bongkar)</th><th>Estimasi ALB (tiba → bongkar)</th><th>Status akhir</th><th>Lokasi tiba</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($tiba as $p)
                            <tr>
                                <td><b>{{ $p->plat }}</b> · {{ $p->supir->name }}</td>
                                <td>{{ $p->pks->label }}</td>
                                <td>{{ $p->berangkat_at->format('H.i') }}</td>
                                <td>{{ $p->tiba_at->format('H.i') }}</td>
                                <td>{{ Format::durasi($p->durasiMenit()) }}</td>
                                <td>{{ $p->rentangEstimasi() }} mnt</td>
                                @include('admin._kolom_bongkar', ['p' => $p])
                                <td>Sesuai · {{ Format::angka($p->jarak_tiba_km, 1) }} km</td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="redup" style="text-align: center">Belum ada truk yang tiba hari ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <aside class="samping">
        <div class="kartu">
            <div class="baris"><h2>Peta</h2><span class="redup kecil">Asal dan PKS tujuan pengiriman aktif</span></div>
            <div id="peta" class="peta" role="img" aria-label="Peta asal dan PKS tujuan pengiriman aktif"></div>
            <div class="legenda">
                <span><i class="penanda-ram"></i>Lokasi asal</span>
                <span><i class="garis" style="border-color:#1F7A3F"></i>Dalam perjalanan</span>
                <span><i class="garis putus" style="border-color:#1F7A3F"></i>Menunggu berangkat</span>
                <span class="redup">warna garis = perkiraan status</span>
            </div>
        </div>
        <div class="kartu" style="gap: 8px; font-size: 13px">
            <b>Arti warna status (umur TBS sejak panen)</b>
            <span><span class="chip chip-hijau">Hijau</span> di bawah {{ config('tbs.batas_kuning_jam') }} jam</span>
            <span><span class="chip chip-kuning">Kuning</span> {{ config('tbs.batas_kuning_jam') }}–{{ config('tbs.batas_merah_jam') }} jam, ALB mulai naik nyata</span>
            <span><span class="chip chip-merah">Merah</span> lebih dari {{ config('tbs.batas_merah_jam') }} jam, atau ALB di atas {{ Format::angka(config('tbs.batas_alb_merah')) }}%</span>
            <span class="redup kecil">Estimasi ALB = ALB awal fraksi + {{ Format::angka(config('tbs.laju_alb_per_hari')) }} × umur (jam) ÷ 24 (Krisdiarto dkk., 2017).</span>
        </div>
    </aside>
</main>
@endsection

@push('skrip')
<script>
    PetaTBS.buat('peta', { garis: @json($garis), sorot: @json($garis->pluck('pks')->unique()->values()), fokus: 'garis' });
    setTimeout(() => location.reload(), 30000);
</script>
@endpush
