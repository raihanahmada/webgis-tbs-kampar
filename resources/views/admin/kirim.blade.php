@extends('layouts.app')
@section('judul', 'Kirim TBS · Admin RAM')
@use('App\Support\Format')

@section('isi')
<main class="halaman">
    <section class="utama">
        <form method="GET" action="{{ route('admin.kirim') }}" class="kartu" id="form-cari">
            <h2>1. Data keberangkatan</h2>

            <div class="lokasi" id="kotak-lokasi">
                <div>
                    <b>Lokasi RAM</b>
                    <span class="redup kecil" id="teks-lokasi">
                        @if ($input)
                            {{ Format::angka($input['lat'], 5) }}, {{ Format::angka($input['lng'], 5) }}
                            @isset($input['akurasi']) (akurasi ±{{ Format::angka($input['akurasi'], 0) }} m) @endisset
                        @else
                            Belum diambil. Lokasi dibaca dari GPS HP/laptop ini.
                        @endif
                    </span>
                </div>
                <button type="button" class="tombol tombol-garis" id="tombol-lokasi">Ambil lokasi</button>
                <input type="hidden" name="lat" id="lat" value="{{ $input['lat'] ?? '' }}">
                <input type="hidden" name="lng" id="lng" value="{{ $input['lng'] ?? '' }}">
                <input type="hidden" name="akurasi" id="akurasi" value="{{ $input['akurasi'] ?? '' }}">
            </div>
            @if ($simulasi)
                <p class="pesan kecil" style="margin: 0">Mode simulasi aktif: klik peta untuk memilih lokasi RAM. <a href="#peta" class="ke-peta">Lihat peta</a></p>
            @endif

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
            <div class="grid-isian">
                <label>Plat nomor
                    <input type="text" name="plat" id="plat" required maxlength="20" value="{{ $input['plat'] ?? $supirs->first()?->plat }}">
                </label>
                <label>Tonase (ton)
                    <input type="number" name="tonase" step="0.01" min="0.1" max="40" required value="{{ $input['tonase'] ?? '7.5' }}">
                </label>
                <label class="lebar-hp">Waktu panen tertua
                    <input type="datetime-local" name="waktu_panen" required max="{{ now()->format('Y-m-d\TH:i') }}"
                        value="{{ isset($input['waktu_panen']) ? \Illuminate\Support\Carbon::parse($input['waktu_panen'])->format('Y-m-d\TH:i') : now()->subHours(6)->format('Y-m-d\TH:i') }}">
                </label>
                <label class="lebar-hp">Fraksi panen
                    <select name="fraksi">
                        @foreach (config('tbs.alb_awal') as $f => $albAwal)
                            <option value="{{ $f }}" @selected(($input['fraksi'] ?? config('tbs.fraksi_bawaan')) == $f)>Fraksi {{ $f }} · ALB {{ Format::angka($albAwal) }}%</option>
                        @endforeach
                    </select>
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
                @foreach (['supir_id', 'plat', 'tonase', 'waktu_panen', 'fraksi', 'lat', 'lng', 'akurasi'] as $k)
                    <input type="hidden" name="{{ $k }}" value="{{ $input[$k] ?? '' }}">
                @endforeach
                <div class="baris">
                    <h2>2. Pilih PKS tujuan</h2>
                    <span class="redup kecil">Urut dari zona waktu tempuh tercepat (Service Area ArcMap)</span>
                </div>
                @forelse ($rekomendasi as $i => $r)
                    <label class="rekom">
                        <input type="radio" name="pks_id" value="{{ $r['pks']->id_pks }}" required @checked($i === 0)>
                        <span class="peringkat">{{ $i + 1 }}</span>
                        <span class="nama">
                            <b>{{ $r['pks']->label }}</b>
                            <span class="redup kecil">Kec. {{ ucwords(strtolower($r['pks']->kecamatan)) }} · garis lurus {{ Format::angka($r['jarak_lurus_km']) }} km</span>
                        </span>
                        <span class="info">Waktu tempuh <b>{{ $r['dari'] }}–{{ $r['menit'] }} mnt</b></span>
                        <span class="info">Umur saat tiba <b>≤ {{ Format::angka($r['umur_tiba']) }} jam</b></span>
                        <span class="info">Estimasi ALB <b>{{ Format::angka($r['alb'], 2) }}%</b></span>
                        <span class="{{ Format::chip($r['status']) }}">{{ $r['status'] }}</span>
                    </label>
                @empty
                    <p class="pesan pesan-galat">Lokasi ini di luar semua zona service area (lebih dari {{ config('tbs.maks_waktu_tempuh_menit') }} menit dari setiap PKS).</p>
                @endforelse
                @error('pks_id') <p class="galat">{{ $message }}</p> @enderror
                @if ($rekomendasi->isNotEmpty())
                    <div class="baris">
                        <span class="redup">Tugas dikirim ke HP supir. Timer mulai saat supir menekan Berangkat.</span>
                        <button type="submit" class="tombol">Kirim ke HP supir</button>
                    </div>
                @endif
            </form>
        @endif
    </section>

    <aside class="samping">
        <div class="kartu">
            <div class="baris"><h2>Peta</h2><span class="redup kecil">Lokasi RAM dan 46 PKS</span></div>
            <div id="peta" class="peta" role="img" aria-label="Peta lokasi RAM, PKS, dan zona waktu tempuh PKS terpilih"></div>
            <div class="legenda">
                <span><i class="penanda-ram"></i>Lokasi RAM</span>
                <span><i class="titik" style="background:#1F5135"></i>PKS rekomendasi</span>
                <span><i class="titik" style="background:#2F6FB3"></i>PKS dipilih</span>
                <span><i class="titik" style="background:#7C8A82"></i>PKS lain</span>
            </div>
            <div class="legenda" aria-label="Zona waktu tempuh ke PKS dipilih">
                @foreach (['0–30' => '#0B5D3B', '30–60' => '#2E7D4F', '60–90' => '#5B9A5F', '90–120' => '#8DB870', '120–150' => '#BFD48A', '150–180' => '#E3E3A0', '180–240' => '#F2EBC4'] as $z => $w)
                    <span><i class="kotak" style="background: {{ $w }}"></i>{{ $z }}</span>
                @endforeach
                <span class="redup">menit</span>
            </div>
        </div>
        <p class="redup kecil" style="margin: 0">Zona = Service Area Network Analyst (ArcMap), disederhanakan 50 m. Garis putus-putus = garis lurus, bukan rute jalan.</p>
    </aside>
</main>
@endsection

@push('skrip')
<script>
    // plat ikut supir yang dipilih
    document.querySelectorAll('input[name=supir_id]').forEach((r) => r.addEventListener('change', () => {
        document.getElementById('plat').value = r.dataset.plat || '';
    }));

    const asalAwal = @json($input ? [(float) $input['lat'], (float) $input['lng']] : null);
    const maksAkurasi = @json(config('tbs.akurasi_gps_maks_m'));
    const teks = document.getElementById('teks-lokasi');
    let peta = null;

    function isiLokasi(l) {
        document.getElementById('lat').value = l.lat.toFixed(6);
        document.getElementById('lng').value = l.lng.toFixed(6);
        document.getElementById('akurasi').value = Math.round(l.akurasi);
        teks.textContent = l.lat.toFixed(5).replace('.', ',') + ', ' + l.lng.toFixed(5).replace('.', ',')
            + (l.simulasi ? ' (titik simulasi)' : ' (akurasi ±' + Math.round(l.akurasi) + ' m)')
            + (!l.simulasi && l.akurasi > maksAkurasi ? ' · sinyal GPS lemah, tunggu sebentar lalu ambil ulang' : '');
        if (peta) peta.aturAsal([l.lat, l.lng]);
    }

    function ambilLokasi() {
        teks.textContent = 'Membaca GPS…';
        LokasiHP.ambil().then(isiLokasi).catch((e) => { teks.textContent = e.message; });
    }
    document.getElementById('tombol-lokasi').addEventListener('click', ambilLokasi);

    PetaTBS.buat('peta', {
        asal: asalAwal,
        zona: true,
        sorot: @json($rekomendasi ? $rekomendasi->pluck('pks.id_pks') : []),
        pilih: @json($rekomendasi?->first()['pks']->id_pks ?? null),
        fokus: asalAwal ? 'asal' : 'kampar',
        klik: @json($simulasi) ? (ll) => { LokasiHP.simulasi = ll; ambilLokasi(); } : null,
    }).then((p) => {
        peta = p;
        document.querySelectorAll('input[name=pks_id]').forEach((r) => r.addEventListener('change', () => peta.pilih(r.value)));
    });

    // ambil lokasi otomatis saat halaman pertama dibuka
    if (!asalAwal && !@json($simulasi)) ambilLokasi();
</script>
@endpush
