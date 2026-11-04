@extends('layouts.app')
@section('judul', 'Kirim TBS · Admin RAM')
@use('App\Support\Format')

@section('isi')
<main class="halaman">
    <section class="utama">
        <form method="GET" action="{{ route('admin.kirim') }}" class="kartu">
            <h2>1. Data keberangkatan</h2>
            <fieldset style="border: 0; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 8px">
                <legend class="redup" style="margin-bottom: 8px">Supir</legend>
                <div class="pilihan">
                    @foreach ($supirs as $s)
                        <label>
                            <input type="radio" name="supir_id" value="{{ $s->id }}" data-plat="{{ $s->plat }}" required
                                @checked(($input['supir_id'] ?? old('supir_id', $supirs->first()?->id)) == $s->id)>
                            <span><b>{{ $s->name }}</b><br><span class="redup">{{ $s->plat }}</span></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="grid-3">
                <label>Plat nomor
                    <input type="text" name="plat" id="plat" required maxlength="20" value="{{ $input['plat'] ?? $supirs->first()?->plat }}">
                </label>
                <label>Tonase (ton)
                    <input type="number" name="tonase" step="0.01" min="0.1" max="40" required value="{{ $input['tonase'] ?? '7.5' }}">
                </label>
                <label>Waktu panen tertua
                    <input type="datetime-local" name="waktu_panen" required max="{{ now()->format('Y-m-d\TH:i') }}"
                        value="{{ isset($input['waktu_panen']) ? \Illuminate\Support\Carbon::parse($input['waktu_panen'])->format('Y-m-d\TH:i') : now()->subHours(6)->format('Y-m-d\TH:i') }}">
                </label>
            </div>
            @if ($errors->any())
                <div class="pesan pesan-galat" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="baris">
                <span class="redup">
                    @if ($umurSekarang !== null) TBS sudah {{ Format::angka($umurSekarang) }} jam sejak panen. @else Waktu panen = tandan tertua dalam muatan. @endif
                </span>
                <button type="submit" name="cari" value="1" class="tombol">Cari PKS tujuan</button>
            </div>
        </form>

        @if ($rekomendasi)
            <form method="POST" action="{{ route('admin.kirim.store') }}" class="kartu">
                @csrf
                @foreach (['supir_id', 'plat', 'tonase', 'waktu_panen'] as $k)
                    <input type="hidden" name="{{ $k }}" value="{{ $input[$k] }}">
                @endforeach
                <div class="baris">
                    <h2>2. Pilih PKS tujuan</h2>
                    <span class="redup kecil">Urut dari waktu tempuh terkecil dari RAM mitra</span>
                </div>
                @forelse ($rekomendasi as $i => $r)
                    <label class="rekom">
                        <input type="radio" name="pks_id" value="{{ $r['pks']->id_pks }}" required>
                        <span class="peringkat">{{ $i + 1 }}</span>
                        <span class="nama">
                            <b>{{ $r['pks']->label }}</b>
                            <span class="redup kecil">Kec. {{ $r['pks']->kecamatan }} · rute {{ Format::angka($r['jarak_km']) }} km</span>
                        </span>
                        <span class="info">Waktu tempuh <b>≈ {{ Format::angka($r['menit'], 0) }} mnt</b></span>
                        <span class="info">Umur saat tiba <b>{{ Format::angka($r['umur_tiba']) }} jam</b></span>
                        <span class="info">ALB <b>+{{ Format::angka($r['alb'], 2) }}%</b></span>
                        <span class="{{ Format::chip($r['status']) }}">{{ $r['status'] }}</span>
                    </label>
                @empty
                    <p class="pesan pesan-galat">Tidak ada PKS yang terjangkau dalam {{ config('tbs.maks_waktu_tempuh_menit') }} menit.</p>
                @endforelse
                @error('pks_id') <p class="galat">{{ $message }}</p> @enderror
                <div class="baris">
                    <span class="redup">Tugas dikirim ke HP supir. Timer mulai saat supir menekan Berangkat.</span>
                    <button type="submit" class="tombol">Kirim ke HP supir</button>
                </div>
            </form>
        @endif
    </section>

    <aside class="samping">
        <div class="kartu">
            <div class="baris"><h2>Peta</h2><span class="redup kecil">RAM mitra dan 47 PKS</span></div>
            <div id="peta" class="peta" role="img" aria-label="Peta RAM mitra, PKS, dan zona waktu tempuh"></div>
            <div class="legenda">
                <span><i class="penanda-ram"></i>RAM mitra</span>
                <span><i class="titik" style="background:#1F5135"></i>5 PKS teratas</span>
                <span><i class="titik" style="background:#2F6FB3"></i>PKS dipilih + rute</span>
                <span><i class="titik" style="background:#7C8A82"></i>PKS lain</span>
            </div>
        </div>
        <p class="redup kecil" style="margin: 0">Data waktu tempuh, rute, dan zona masih dummy sampai hasil ArcMap tersedia.</p>
    </aside>
</main>
@endsection

@push('skrip')
<script>
    // plat ikut supir yang dipilih
    document.querySelectorAll('input[name=supir_id]').forEach((r) => r.addEventListener('change', () => {
        document.getElementById('plat').value = r.dataset.plat || '';
    }));

    PetaTBS.buat('peta', {
        zona: true,
        sorot: @json($rekomendasi ? $rekomendasi->pluck('pks.id_pks') : []),
        fokus: 'ram',
    }).then((peta) => {
        document.querySelectorAll('input[name=pks_id]').forEach((r) => r.addEventListener('change', () => peta.pilih(r.value)));
    });
</script>
@endpush
