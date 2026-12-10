@extends('layouts.app')
@section('judul', 'Tugas · Supir')
@use('App\Support\Format')

@section('isi')
<main class="hp">
    <a href="{{ route('supir.index') }}" class="redup kembali">&larr; Semua tugas</a>
    @include('supir._notif', ['idTugasDibuka' => $p->id])

    @if (session('pesan')) <div class="pesan" role="status">{{ session('pesan') }}</div> @endif
    @if ($errors->any()) <div class="pesan pesan-galat" role="alert">{{ $errors->first() }}</div> @endif

    <div class="kartu">
        <span class="redup kecil">PKS tujuan</span>
        <h1 style="font-size: 20px">{{ $p->pks->label }}</h1>
        <span class="redup">Kec. {{ ucwords(strtolower($p->pks->kecamatan)) }}</span>
        <div class="grid-2">
            <div class="info">Muatan <b>{{ $p->plat }} · {{ Format::angka($p->tonase, 2) }} ton</b></div>
            <div class="info">Waktu panen <b>{{ $p->waktu_panen->format('d/m H.i') }}</b></div>
            <div class="info">Perkiraan waktu tempuh <b>{{ $p->rentangEstimasi() }} menit</b></div>
            <div class="info">Fraksi <b>{{ $p->fraksi }}</b></div>
        </div>
    </div>

    @if ($p->status === 'menunggu')
        <div class="kartu tengah">
            <span class="redup">Tekan saat truk mulai jalan dari RAM. Lokasi HP dicatat sebagai titik berangkat.</span>
            <form method="POST" action="{{ route('supir.berangkat', $p) }}" class="form-lokasi" data-wajib="0" style="width: 100%">
                @csrf
                <input type="hidden" name="lat"><input type="hidden" name="lng">
                <button type="submit" class="tombol tombol-besar">Berangkat</button>
            </form>
            <span class="redup kecil">Perkiraan saat tiba: <span class="{{ Format::chip($perkiraan['status']) }}">≤ {{ Format::angka($perkiraan['umur']) }} jam · ALB {{ Format::angka($perkiraan['alb'], 2) }}%</span></span>
        </div>
    @elseif ($p->status === 'berangkat')
        <div class="kartu tengah">
            <span class="redup">Waktu berjalan sejak berangkat {{ $p->berangkat_at->format('H.i') }}</span>
            <span class="jam-besar" data-timer="{{ $p->berangkat_at->toIso8601String() }}">00:00:00</span>
            <span class="redup">Perkiraan tiba paling lambat <b>{{ $p->perkiraanTiba()->format('H.i') }}</b></span>
            <span class="{{ Format::chip($perkiraan['status']) }}">Perkiraan saat tiba: ≤ {{ Format::angka($perkiraan['umur']) }} jam · ALB {{ Format::angka($perkiraan['alb'], 2) }}%</span>
            <form method="POST" action="{{ route('supir.tiba', $p) }}" class="form-lokasi" data-wajib="1" style="width: 100%">
                @csrf
                <input type="hidden" name="lat"><input type="hidden" name="lng">
                <button type="submit" class="tombol tombol-besar">Tiba di PKS</button>
            </form>
            <span class="redup kecil">Konfirmasi tiba hanya bisa dalam radius {{ Format::angka(config('tbs.radius_tiba_km')) }} km dari PKS tujuan.</span>
        </div>
    @elseif ($p->menungguBongkar())
        <div class="kartu tengah">
            <span class="redup">Tiba {{ $p->tiba_at->format('d/m H.i') }} · durasi {{ Format::durasi($p->durasiMenit()) }} · menunggu bongkar sejak tiba</span>
            <span class="jam-besar" data-timer="{{ $p->tiba_at->toIso8601String() }}">00:00:00</span>
            <div class="grid-2" style="width: 100%">
                <div class="info">Saat tiba <b><span class="{{ Format::chip($p->status_mutu) }}">{{ $p->status_mutu }}</span> {{ Format::angka($p->umur_jam) }} jam · ALB {{ Format::angka($p->alb, 2) }}%</b></div>
                <div class="info">Umur TBS sekarang <b><span class="{{ Format::chip($perkiraan['status']) }}">{{ $perkiraan['status'] }}</span> {{ Format::angka($perkiraan['umur']) }} jam · ALB {{ Format::angka($perkiraan['alb'], 2) }}%</b></div>
            </div>
            <form method="POST" action="{{ route('supir.bongkar', $p) }}" style="width: 100%">
                @csrf
                <button type="submit" class="tombol tombol-besar">Muatan sudah dibongkar</button>
            </form>
            <span class="redup kecil">Tekan setelah seluruh muatan selesai diturunkan di PKS. Umur TBS dan ALB dihitung sampai saat itu.</span>
        </div>
    @else
        <div class="kartu kartu-sorot tengah">
            <span class="redup">Tiba {{ $p->tiba_at->format('d/m H.i') }} · durasi {{ Format::durasi($p->durasiMenit()) }} · dibongkar {{ $p->bongkar_at->format('H.i') }}</span>
            <span class="{{ Format::chip($p->status_mutu_bongkar) }}" style="font-size: 16px; padding: 8px 16px">{{ $p->status_mutu_bongkar }}</span>
            <div class="grid-2" style="width: 100%">
                <div class="info">Umur TBS saat bongkar <b>{{ Format::angka($p->umur_bongkar_jam) }} jam</b></div>
                <div class="info">Estimasi ALB saat bongkar <b>{{ Format::angka($p->alb_bongkar, 2) }}%</b></div>
                <div class="info">Umur TBS saat tiba <b>{{ Format::angka($p->umur_jam) }} jam</b></div>
                <div class="info">Estimasi ALB saat tiba <b>{{ Format::angka($p->alb, 2) }}%</b></div>
            </div>
        </div>
    @endif

    <div class="kartu">
        <div class="baris"><b>Peta</b><span class="redup kecil">Garis lurus, bukan rute jalan</span></div>
        @if ($simulasi && $p->status !== 'tiba')
            <p class="pesan kecil" style="margin: 0">Mode simulasi: klik peta untuk memilih posisi HP.</p>
        @endif
        <div id="peta" class="peta peta-kecil" role="img" aria-label="Lokasi asal dan PKS tujuan"></div>
    </div>
</main>
@endsection

@push('skrip')
<script>
    PetaTBS.buat('peta', {
        asal: @json($p->titikAsal()),
        pilih: @json($p->pks_id),
        zona: true,
        fokus: 'pilih',
        klik: @json($simulasi) ? (ll) => { LokasiHP.simulasi = ll; } : null,
    });

    // Tombol Berangkat/Tiba: baca GPS HP dulu, lalu kirim formulir
    document.querySelectorAll('.form-lokasi').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.siap) return;
            e.preventDefault();
            const tombol = form.querySelector('button');
            const label = tombol.textContent;
            tombol.disabled = true;
            tombol.textContent = 'Membaca lokasi HP…';
            LokasiHP.ambil()
                .then((l) => { form.lat.value = l.lat; form.lng.value = l.lng; })
                .catch((err) => {
                    if (form.dataset.wajib === '1') throw err;
                })
                .then(() => { form.dataset.siap = '1'; form.submit(); })
                .catch((err) => { alert(err.message); tombol.disabled = false; tombol.textContent = label; });
        });
    });
</script>
@endpush
