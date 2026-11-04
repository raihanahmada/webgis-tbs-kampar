@extends('layouts.app')
@section('judul', 'Monitoring · Admin RAM')
@use('App\Support\Format')

@section('isi')
<main class="halaman">
    <section class="utama">
        <div class="grid-3">
            <div class="angka"><span>Menunggu supir berangkat</span><b>{{ $nTunggu }}</b></div>
            <div class="angka"><span>Dalam perjalanan</span><b>{{ $nJalan }}</b></div>
            <div class="angka"><span>Tiba hari ini</span><b>{{ $tiba->count() }}</b></div>
        </div>

        <div class="kartu">
            <div class="baris">
                <h2>Pengiriman aktif</h2>
                <span class="redup kecil">Halaman diperbarui otomatis tiap 30 detik</span>
            </div>
            @forelse ($aktif as $p)
                @php($jalan = $p->status === \App\Models\Pengiriman::BERANGKAT)
                @php($lewat = $jalan ? (int) floor($p->berangkat_at->diffInMinutes(now()) - $p->estimasi_menit) : 0)
                <div class="tugas">
                    <div style="flex: 1 1 220px">
                        <b>{{ $p->plat }} · {{ $p->supir->name }}</b>
                        <span class="redup kecil">Tujuan {{ $p->pks->label }} · {{ Format::angka($p->tonase, 2) }} ton</span>
                    </div>
                    <div style="flex: 0 1 180px">
                        <span class="chip {{ $jalan ? 'chip-jalan' : 'chip-netral' }}" style="align-self: flex-start">{{ $jalan ? 'Dalam perjalanan' : 'Menunggu supir berangkat' }}</span>
                        <span class="redup kecil">{{ $jalan ? 'berangkat '.$p->berangkat_at->format('H.i') : 'dikirim '.$p->dikirim_at->format('H.i').' ke HP supir' }}</span>
                    </div>
                    <div class="info" style="flex: 0 1 120px">Waktu berjalan
                        @if ($jalan) <span class="timer" data-timer="{{ $p->berangkat_at->toIso8601String() }}"></span> @else <span class="timer">--:--:--</span> @endif
                    </div>
                    <div class="info" style="flex: 0 1 150px">Perkiraan tiba
                        <b>{{ $jalan ? 'pukul '.$p->perkiraanTiba()->format('H.i') : Format::angka($p->estimasi_menit, 0).' mnt setelah berangkat' }}</b>
                        @if ($lewat > 0) <span class="telat">lewat perkiraan {{ $lewat }} mnt</span> @endif
                    </div>
                    <div class="info" style="flex: 0 1 140px">Umur TBS saat tiba
                        <span class="{{ Format::chip($p->perkiraan_status) }}" style="align-self: flex-start">≈ {{ Format::angka($p->perkiraan_umur) }} jam · {{ $p->perkiraan_status }}</span>
                    </div>
                </div>
            @empty
                <p class="redup" style="text-align: center; padding: 16px; margin: 0">Tidak ada pengiriman aktif.</p>
            @endforelse
            <p class="redup kecil" style="margin: 0">Waktu berangkat dan tiba dikonfirmasi supir dari HP-nya. Perjalanan tidak dilacak.</p>
        </div>

        <div class="kartu">
            <h2>Tiba hari ini</h2>
            <div class="tabel-wadah">
                <table>
                    <thead>
                        <tr><th>Plat · supir</th><th>PKS tujuan</th><th>Berangkat</th><th>Tiba</th><th>Durasi</th><th>Estimasi</th><th>Umur TBS</th><th>ALB</th><th>Status</th><th>Lokasi tiba</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($tiba as $p)
                            <tr>
                                <td><b>{{ $p->plat }}</b> · {{ $p->supir->name }}</td>
                                <td>{{ $p->pks->label }}</td>
                                <td>{{ $p->berangkat_at->format('H.i') }}</td>
                                <td>{{ $p->tiba_at->format('H.i') }}</td>
                                <td>{{ Format::durasi($p->durasiMenit()) }}</td>
                                <td>{{ Format::angka($p->estimasi_menit, 0) }} mnt</td>
                                <td>{{ Format::angka($p->umur_jam) }} jam</td>
                                <td>+{{ Format::angka($p->alb, 2) }}%</td>
                                <td><span class="{{ Format::chip($p->status_mutu) }}">{{ $p->status_mutu }}</span></td>
                                <td>Sesuai · {{ Format::angka($p->jarak_tiba_km, 1) }} km</td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="redup" style="text-align: center">Belum ada truk yang tiba hari ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <aside class="samping">
        <div class="kartu">
            <div class="baris"><h2>Peta</h2><span class="redup kecil">RAM mitra dan PKS tujuan aktif</span></div>
            <div id="peta" class="peta" role="img" aria-label="Peta RAM mitra dan PKS tujuan aktif"></div>
            <div class="legenda">
                <span><i class="penanda-ram"></i>RAM mitra</span>
                <span><i class="titik" style="background:#1F5135"></i>PKS tujuan aktif + rute</span>
                <span><i class="titik" style="background:#7C8A82"></i>PKS lain</span>
            </div>
        </div>
        <div class="kartu" style="gap: 8px; font-size: 13px">
            <b>Arti warna status</b>
            <span><span class="chip chip-hijau">Hijau</span> umur TBS di bawah {{ config('tbs.batas_kuning_jam') }} jam</span>
            <span><span class="chip chip-kuning">Kuning</span> {{ config('tbs.batas_kuning_jam') }}–{{ config('tbs.batas_merah_jam') }} jam, peringatan dini</span>
            <span><span class="chip chip-merah">Merah</span> lebih dari {{ config('tbs.batas_merah_jam') }} jam (Permentan 13/2024)</span>
            <span class="redup kecil">Kenaikan ALB = {{ Format::angka(config('tbs.laju_alb_per_hari'), 2) }} × umur (jam) ÷ 24, perkiraan minimum ALB buah.</span>
        </div>
    </aside>
</main>
@endsection

@push('skrip')
<script>
    PetaTBS.buat('peta', { sorot: @json($tujuanAktif), rute: @json($tujuanAktif), fokus: 'ram' });
    setTimeout(() => location.reload(), 30000);
</script>
@endpush
