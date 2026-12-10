# Dokumentasi Projek WebGIS Monitoring TBS Kampar

## 1. Pendahuluan

### 1.1 Latar belakang

Mutu Tandan Buah Segar (TBS) kelapa sawit turun seiring waktu sejak panen. Asam Lemak Bebas (ALB) di dalam buah naik terus sampai TBS diolah di Pabrik Kelapa Sawit (PKS). Ramp (RAM) mitra di Kabupaten Kampar mengumpulkan TBS dari petani lalu mengirimnya dengan truk ke PKS. Pilihan PKS tujuan dan lama perjalanan menentukan mutu TBS saat tiba.

Projek ini membangun WebGIS yang membantu admin RAM memilih PKS tujuan berdasarkan zona waktu tempuh hasil Network Analyst, memperkirakan umur dan ALB TBS saat tiba, lalu memantau perjalanan truk sampai tiba di PKS.

### 1.2 Tujuan

1. Menampilkan PKS di Kabupaten Kampar beserta zona waktu tempuh truk menuju tiap PKS.
2. Memberi rekomendasi PKS tujuan dari lokasi RAM yang dibaca dari GPS perangkat.
3. Memperkirakan umur TBS, ALB, dan status mutu (Hijau, Kuning, Merah) saat tiba.
4. Mengirim tugas ke HP supir dan mencatat waktu berangkat serta tiba dengan lokasi GPS.
5. Menyajikan rekap perjalanan dan ketepatan perkiraan waktu tempuh.

### 1.3 Pengguna dan batasan

Aplikasi memiliki dua peran. **Admin RAM** mengisi data muatan, memilih PKS, memantau perjalanan, dan melihat rekap. **Supir** menerima tugas di HP, menekan Berangkat saat truk jalan, dan menekan Tiba di PKS saat sampai.

Batasan projek:

- Wilayah kajian adalah Kabupaten Kampar, Riau (21 kecamatan) dengan 46 PKS.
- Satu RAM mitra. Titik RAM tidak disimpan tetap, tetapi dibaca dari GPS HP saat input.
- Waktu tempuh memakai zona Service Area (rentang menit), bukan rute jalan per perjalanan.
- Model ALB memakai parameter literatur, belum dikalibrasi dengan uji laboratorium.

## 2. Data dan Sumber

### 2.1 Data mentah

Tabel: Data mentah yang dipakai projek

| No | Data | Isi | Sumber |
|---|---|---|---|
| 1 | Titik PKS | 47 PKS di dalam batas Kampar; ID, nama pabrik, perusahaan, kecamatan, tingkat keyakinan lokasi | Universal Mill List (UML.xlsx) |
| 2 | Kapasitas PKS | Kapasitas olah (ton/jam), digabung ke titik PKS berdasarkan ID UML | Trase, Indonesia Palm Oil Mills |
| 3 | Daftar PKS berizin | 49 nama PKS berizin di Kampar, dipakai sebagai pembanding | Kabar Sawit (2023) |
| 4 | Batas kecamatan | 21 poligon kecamatan Kabupaten Kampar, WGS 84 | Repositori GitHub Alf-Anas/batas-administrasi-indonesia |
| 5 | Jaringan jalan | Jalan seluruh Sumatra, kelas jalan (fclass), unduhan 2 November 2026 | OpenStreetMap melalui Geofabrik |
| 6 | Parameter ALB | ALB awal per fraksi, laju kenaikan ALB, batas waktu dan batas ALB | Jurnal (lihat Tabel 3 dan Daftar Pustaka) |
| 7 | Peta dasar | Ubin peta latar di aplikasi web | OpenStreetMap (tile.openstreetmap.org) |

Dari 47 PKS, PKS PO1000011194 (Kencana Agro Persada) tidak ikut dalam Network Analyst sehingga data akhir berisi 46 PKS. Tingkat keyakinan lokasi UML untuk 46 PKS tersebut: 34 PKS "Fully Verified" dan 12 PKS "High Confidence".

### 2.2 Kelas jalan dan kecepatan truk

Jalan OSM dipotong dengan buffer 10 km di sekitar batas Kampar (65.754 segmen), lalu diberi kelas dan kecepatan truk. Waktu tempuh tiap segmen (kolom MENIT) dihitung dari panjang segmen dibagi kecepatan.

Tabel: Kelas jalan dan kecepatan truk di Network Analyst

| Kelas | fclass OSM | Kecepatan (km/jam) | Jumlah segmen |
|---|---|---|---|
| Arteri | motorway, trunk, primary beserta link | 45 | 1.467 |
| Kolektor | secondary, tertiary beserta link | 35 | 2.224 |
| Lokal | residential, service, living_street, unclassified | 25 | 60.584 |
| Jalan tanah | track, track_grade1 sampai track_grade4 | 15 | 1.479 |

Kecepatan per kelas adalah asumsi tim untuk truk bermuatan TBS. Sebagai pembanding, Putra dkk. (2021) mencatat kecepatan rata-rata truk TBS di jalan kebun 12,7 sampai 15,4 km/jam, sesuai dengan kelas jalan tanah.

### 2.3 Parameter mutu TBS

Tabel: Parameter estimasi ALB dan status mutu

| No | Parameter | Nilai di aplikasi | Sumber |
|---|---|---|---|
| 1 | ALB awal saat panen, fraksi 1 / 2 / 3 | 1,7% / 1,8% / 2,1% | Krisdiarto dkk. (2017) |
| 2 | Laju kenaikan ALB TBS utuh | 0,1% per 24 jam | Lubis (1992) dalam Krisdiarto dkk. (2017) |
| 3 | Batas Hijau ke Kuning | 16 jam sejak panen | Budiyanto dkk. (2005) dalam Krisdiarto dan Sutiarso (2016) |
| 4 | Batas Kuning ke Merah | 24 jam sejak panen | Hartono (2012) dalam Putra dkk. (2021) |
| 5 | Batas ALB Merah | lebih dari 3% | Mangoensoekarjo dan Tojib (2008) dalam Krisdiarto dkk. (2017) |

Rumus yang dipakai:

```
ALB(t) = ALB awal (fraksi) + 0,1 x t / 24        t = umur TBS dalam jam
Status = Merah   bila t > 24 jam atau ALB > 3%
         Hijau   bila t < 16 jam
         Kuning  bila 16 <= t <= 24 jam
```

### 2.4 Data hasil olahan untuk web

Tabel: Berkas data yang dipakai aplikasi

| Berkas | Isi | Ukuran | Dipakai oleh |
|---|---|---|---|
| public/data/pks_kampar.geojson | 46 titik PKS dan atributnya | 10 KB | Peta Leaflet, seeder basis data |
| public/data/batas_kecamatan_kampar.geojson | 21 poligon kecamatan, 3.220 titik | 59 KB | Peta Leaflet |
| public/data/service_area/<id_pks>.geojson | 7 zona waktu tempuh satu PKS | rata-rata 314 KB, 46 berkas | Peta Leaflet (hanya PKS yang dipilih) |
| resources/data/service_area_indeks.json | 322 zona semua PKS beserta kotak batas (bbox) | 14,1 MB | Server, cek titik di dalam zona |
| Tabel pks (basis data) | 46 PKS | | Rekomendasi, monitoring, rekap |

Service Area asli dari ArcMap berisi 322 poligon dengan 5.697.731 titik. Setelah Simplify Polygon dengan toleransi 50 m jumlah titik menjadi 823.630 (turun 85,5%). Toleransi 50 m setara sekitar 7 detik perjalanan truk pada 25 km/jam sehingga tidak mengubah arti zona 30 menit.

## 3. Teknologi

Tabel: Perangkat lunak dan pustaka

| Perangkat | Versi | Kegunaan |
|---|---|---|
| ArcGIS Desktop (ArcMap) + Network Analyst | 10.8 | Network dataset jalan, Service Area 46 PKS |
| arcpy (Python 2.7) | 10.8 | Simplify Polygon, Project, Features To JSON |
| Python | 3 | Menyusun GeoJSON per PKS dan indeks zona |
| PHP | 8.4 | Menjalankan Laravel |
| Laravel | 13 | Kerangka aplikasi web (rute, kontroler, model, tampilan Blade) |
| MariaDB (XAMPP) | 10.4 | Basis data webgis_tbs |
| Leaflet | 1.9.4 | Peta interaktif di browser |
| minishlink/web-push | 11 | Mengirim notifikasi Web Push (kunci VAPID) |
| Geolocation API browser | | Membaca GPS HP admin dan supir |
| Service Worker | | Menerima notifikasi walau browser HP ditutup |
| Cloudflare Tunnel (cloudflared) | 2026.12.0 | Membagikan aplikasi lokal ke tim lewat HTTPS |
| Node.js + Playwright + Microsoft Edge | | Uji alur otomatis dan uji tampilan responsif |

## 4. Struktur Projek

Kode sumber berada di folder webgis-tbs dengan susunan standar Laravel. Folder dan berkas yang dibuat atau diubah untuk projek ini:

```
webgis-tbs/
|-- app/
|   |-- Http/Controllers/
|   |   |-- AuthController.php          login dan logout
|   |   |-- SupirController.php         daftar tugas, Berangkat, Tiba, langganan push
|   |   |-- Admin/KirimController.php   input muatan, rekomendasi PKS, kirim tugas
|   |   |-- Admin/MonitoringController.php  perjalanan yang sedang berjalan
|   |   `-- Admin/RekapController.php   rekap, MAE/MAPE, ekspor CSV
|   |-- Http/Middleware/PastikanPeran.php   pembatas halaman per peran
|   |-- Models/  User, Pks, Pengiriman, LanggananPush
|   `-- Services/
|       |-- ServiceArea.php     cek titik di dalam zona (point in polygon)
|       |-- Rekomendasi.php     urutan PKS tujuan
|       |-- MutuTbs.php         umur TBS, ALB, status
|       |-- Geo.php             jarak haversine
|       |-- NotifikasiPush.php  kirim Web Push
|       `-- DataSpasial.php     baca GeoJSON PKS
|-- config/tbs.php              parameter model dan pengaturan aplikasi
|-- database/
|   |-- migrations/             tabel users, pks, pengiriman, langganan_push
|   `-- seeders/                akun uji, 46 PKS, contoh perjalanan
|-- public/
|   |-- data/                   GeoJSON PKS, batas, service_area/<id>.geojson
|   |-- js/peta.js              peta Leaflet dan pembacaan GPS
|   |-- css/app.css             tampilan dan aturan responsif
|   |-- sw.js                   service worker notifikasi
|   `-- manifest.webmanifest    ikon dan nama aplikasi di HP
|-- resources/
|   |-- data/service_area_indeks.json   indeks zona untuk server
|   `-- views/                  layouts, auth, admin, supir (Blade)
|-- routes/web.php              daftar rute
|-- routes/console.php          perintah tbs:vapid
|-- scripts/
|   |-- data/01_arcpy_siapkan_data_web.py   ArcMap ke GeoJSON
|   |-- data/02_susun_data_web.py           GeoJSON ke berkas web
|   |-- uji/alur_lengkap.mjs                uji alur 12 langkah
|   |-- uji/audit_responsif.mjs             uji tampilan HP, tablet, laptop
|   `-- jalankan_tunnel.ps1                 server + Cloudflare Tunnel
`-- docs/                       dokumentasi, screenshot, hasil uji
```

## 5. Basis Data

Basis data webgis_tbs berisi empat tabel utama.

Tabel: Tabel users

| Kolom | Tipe | Keterangan |
|---|---|---|
| id, name, email, password | bawaan Laravel | Akun login |
| role | varchar(20) | admin_ram atau supir |
| plat | varchar(20) | Plat truk tetap milik supir |
| no_hp | varchar(20) | Nomor HP supir |

Tabel: Tabel pks

| Kolom | Tipe | Keterangan |
|---|---|---|
| id_pks | varchar(20), kunci utama | ID Universal Mill List |
| nama, perusahaan, kecamatan | varchar | Identitas PKS |
| lat, lng | decimal(10,7) | Koordinat WGS 84 |
| kapasitas | smallint | Kapasitas olah (ton/jam) |

Tabel: Tabel pengiriman

| Kolom | Tipe | Keterangan |
|---|---|---|
| admin_id, supir_id | foreign key ke users | Pengirim tugas dan supir |
| pks_id | foreign key ke pks | PKS tujuan |
| plat, tonase | varchar, decimal | Truk dan berat muatan (ton) |
| waktu_panen, fraksi | datetime, tinyint | Panen tertua dalam muatan, fraksi 1 sampai 3 |
| asal_lat, asal_lng, asal_akurasi_m | decimal, smallint | GPS HP admin saat input |
| estimasi_dari_menit, estimasi_menit | decimal | Batas bawah dan atas zona waktu tempuh |
| status | varchar(20) | menunggu, berangkat, atau tiba |
| dikirim_at, berangkat_at, tiba_at | datetime | Waktu tiap tahap |
| berangkat_lat/lng, tiba_lat/lng | decimal | GPS HP supir saat Berangkat dan Tiba |
| jarak_tiba_km | decimal | Jarak HP ke titik PKS saat Tiba |
| umur_jam, alb, status_mutu | decimal, varchar | Hasil hitung saat tiba |

Tabel: Tabel langganan_push

| Kolom | Tipe | Keterangan |
|---|---|---|
| user_id | foreign key ke users | Supir pemilik HP |
| endpoint | text | Alamat layanan push browser |
| endpoint_hash | char(64), unik | SHA-256 endpoint, mencegah langganan ganda |
| p256dh, auth | varchar | Kunci enkripsi pesan dari browser |

## 6. Alur Kerja

### 6.1 Alur pengolahan data

Data mentah diolah di ArcMap sampai menjadi Service Area, lalu disederhanakan dan diubah ke GeoJSON dengan dua skrip agar bisa dibaca browser dan server.

![Alur pengolahan data dari data mentah sampai aplikasi web](diagram/alur_data.png)

Langkah pengolahan:

1. Jalan OSM dipotong dengan buffer 10 km dari batas Kampar lalu diproyeksikan ke WGS 1984 UTM Zone 47N.
2. Setiap segmen diberi kelas jalan, kecepatan (KEC_KMJ), dan waktu tempuh (MENIT).
3. Network dataset jalan_ND dibuat, lalu Service Area dijalankan untuk 46 PKS dengan batas 30, 60, 90, 120, 150, 180, dan 240 menit, arah perjalanan menuju PKS.
4. Skrip 01 (arcpy) menyederhanakan poligon 50 m per PKS, menggabungkan hasilnya, memproyeksikan ke WGS 1984, dan mengekspor ke GeoJSON.
5. Skrip 02 (Python 3) membulatkan koordinat ke 4 desimal (sekitar 11 m), memecah service area menjadi satu berkas per PKS, dan membuat indeks zona untuk server.

### 6.2 Alur kerja aplikasi web

![Alur kerja aplikasi web antara admin RAM, sistem, dan supir](diagram/alur_web.png)

1. Admin RAM login. Halaman Kirim TBS membaca lokasi RAM dari GPS perangkat.
2. Admin mengisi supir, plat, tonase, waktu panen tertua, dan fraksi kematangan.
3. Server mencari zona service area yang memuat titik RAM untuk setiap PKS, lalu menampilkan 5 PKS tercepat beserta perkiraan umur TBS, ALB, dan status saat tiba.
4. Admin memilih PKS dan menekan Kirim ke HP supir. Server menghitung ulang zona untuk PKS terpilih.
5. Tugas tersimpan dengan status menunggu dan Web Push dikirim ke HP supir.
6. Supir membuka tugas dari notifikasi.
7. Supir menekan Berangkat. Waktu dan lokasi GPS tercatat, status menjadi berangkat.
8. Halaman supir menampilkan waktu berjalan dan perkiraan tiba.
9. Admin memantau perjalanan di halaman Monitoring.
10. Sesampai di PKS, supir menekan Tiba di PKS dan lokasi GPS dikirim.
11. Server menolak bila HP lebih dari 1 km dari titik PKS. Bila di dalam radius, umur TBS, ALB, dan status mutu dihitung dan disimpan.
12. Admin melihat rekap dan ketepatan model lalu mengekspor CSV.

### 6.3 Status pengiriman

Tabel: Perubahan status pengiriman

| Status | Terjadi saat | Data yang dicatat |
|---|---|---|
| menunggu | Admin mengirim tugas | Asal GPS, PKS, rentang zona, waktu kirim |
| berangkat | Supir menekan Berangkat | Waktu dan lokasi berangkat |
| tiba | Supir menekan Tiba di PKS dalam radius 1 km | Waktu dan lokasi tiba, jarak ke PKS, umur TBS, ALB, status mutu |

### 6.4 Daftar rute

Tabel: Rute aplikasi

| Metode | Alamat | Peran | Fungsi |
|---|---|---|---|
| GET/POST | /login | tamu | Form dan proses login |
| GET | /admin/kirim | admin_ram | Input muatan dan rekomendasi PKS |
| POST | /admin/kirim | admin_ram | Simpan tugas dan kirim notifikasi |
| GET | /admin/kirim/{id} | admin_ram | Halaman tugas terkirim |
| GET | /admin/monitoring | admin_ram | Perjalanan yang menunggu dan berangkat |
| GET | /admin/rekap | admin_ram | Rekap perjalanan dan ketepatan model |
| GET | /admin/rekap/ekspor | admin_ram | Unduh CSV |
| GET | /supir | supir | Daftar tugas |
| GET | /supir/cek | supir | Cek tugas baru (JSON, tiap 15 detik) |
| POST | /supir/push | supir | Simpan langganan Web Push |
| GET | /supir/tugas/{id} | supir | Detail tugas |
| POST | /supir/tugas/{id}/berangkat | supir | Konfirmasi berangkat |
| POST | /supir/tugas/{id}/tiba | supir | Konfirmasi tiba |

## 7. Kode Penting

Bagian ini memuat fungsi yang paling menentukan cara kerja aplikasi. Potongan kode diringkas dari berkas aslinya; baris yang tidak berkaitan dengan logika utama dihilangkan.

### 7.1 Cek titik di dalam zona (ServiceArea.php)

Fungsi ini adalah inti analisis spasial di server. Untuk setiap PKS, zona diperiksa dari yang tercepat. Kotak batas (bbox) dipakai sebagai saringan cepat sebelum perhitungan point in polygon. Zona pertama yang memuat titik dipakai sebagai waktu tempuh ke PKS tersebut.

```
public static function zonaUntuk(float $lat, float $lng): array
{
    $hasil = [];
    foreach (self::indeks() as $idPks => $daftarZona) {
        foreach ($daftarZona as $z) {               // urut dari zona tercepat
            [$x1, $y1, $x2, $y2] = $z['bbox'];
            if ($lng < $x1 || $lng > $x2 || $lat < $y1 || $lat > $y2) {
                continue;                           // di luar kotak batas
            }
            if (self::dalamPoligon($lng, $lat, $z['poligon'])) {
                $hasil[$idPks] = ['dari' => $z['dari'], 'sampai' => $z['sampai']];
                break;
            }
        }
    }
    return $hasil;
}
```

Point in polygon memakai metode ray casting: sinar horizontal ditarik dari titik, lalu dihitung berapa kali sinar memotong sisi poligon. Jumlah ganjil berarti titik di dalam. Poligon zona bisa berlubang, sehingga setiap cincin (luar dan lubang) dihitung bergantian dengan aturan even odd.

```
private static function potongSinar(float $x, float $y, array $cincin): bool
{
    $di = false;
    $n = count($cincin);
    for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
        [$xi, $yi] = $cincin[$i];
        [$xj, $yj] = $cincin[$j];
        if (($yi > $y) !== ($yj > $y)
            && $x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi) {
            $di = ! $di;
        }
    }
    return $di;
}
```

### 7.2 Rekomendasi PKS (Rekomendasi.php)

Hasil cek zona digabung dengan data PKS. Untuk setiap PKS dihitung umur TBS saat tiba memakai batas atas zona (perkiraan paling lambat), lalu ALB dan statusnya. PKS di luar 240 menit dibuang, kemudian diurutkan dari zona tercepat dan, dalam zona yang sama, dari jarak garis lurus terpendek.

```
$umurSekarang = MutuTbs::umurJam($waktuPanen, $sekarang);

return Pks::query()->whereIn('id_pks', array_keys($zona))->get()
    ->map(function (Pks $pks) use ($zona, $lat, $lng, $umurSekarang, $fraksi) {
        $z = $zona[$pks->id_pks];
        $nilai = MutuTbs::nilai($umurSekarang + $z['sampai'] / 60, $fraksi);
        return [
            'pks' => $pks, 'dari' => $z['dari'], 'menit' => $z['sampai'],
            'jarak_lurus_km' => Geo::km($lat, $lng, $pks->lat, $pks->lng),
            'umur_tiba' => $nilai['umur'], 'status' => $nilai['status'], 'alb' => $nilai['alb'],
        ];
    })
    ->filter(fn ($r) => $r['menit'] <= config('tbs.maks_waktu_tempuh_menit'))
    ->sortBy([['menit', 'asc'], ['jarak_lurus_km', 'asc']])
    ->values();
```

### 7.3 Model mutu TBS (MutuTbs.php)

```
public static function alb(float $umurJam, ?int $fraksi = null): float
{
    return round(self::albAwal($fraksi)
        + config('tbs.laju_alb_per_hari') * $umurJam / 24, 2);
}

public static function status(float $umurJam, ?float $alb = null): string
{
    if ($umurJam > config('tbs.batas_merah_jam')
        || ($alb !== null && $alb > config('tbs.batas_alb_merah'))) {
        return self::MERAH;
    }
    return $umurJam < config('tbs.batas_kuning_jam') ? self::HIJAU : self::KUNING;
}
```

Semua angka (16 jam, 24 jam, 3%, 0,1% per hari, ALB awal per fraksi) disimpan di config/tbs.php beserta sumbernya, sehingga bisa diubah tanpa mengubah kode.

### 7.4 Jarak garis lurus (Geo.php)

Rumus haversine dipakai untuk jarak garis lurus RAM ke PKS (pengurut kedua rekomendasi) dan jarak HP supir ke PKS saat konfirmasi tiba.

```
public static function km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = M_PI / 180;
    $h = sin(($lat2 - $lat1) * $r / 2) ** 2
        + cos($lat1 * $r) * cos($lat2 * $r) * sin(($lng2 - $lng1) * $r / 2) ** 2;
    return 2 * 6371 * asin(sqrt($h));
}
```

### 7.5 Menyimpan tugas (KirimController::store)

Zona dihitung ulang di server dari koordinat yang dikirim browser, sehingga nilai waktu tempuh tidak bisa diubah dari sisi pengguna. Setelah tugas tersimpan, notifikasi dikirim ke HP supir.

```
// zona dihitung ulang di server, tidak mempercayai nilai dari browser
$zona = ServiceArea::zonaUntuk((float) $data['lat'], (float) $data['lng'])[$data['pks_id']] ?? null;
if (! $zona) {
    throw ValidationException::withMessages(['pks_id' => 'PKS ini di luar jangkauan 240 menit dari lokasi RAM.']);
}
$pengiriman = Pengiriman::create([ ...
    'estimasi_dari_menit' => $zona['dari'],
    'estimasi_menit' => $zona['sampai'],
    'status' => Pengiriman::MENUNGGU, 'dikirim_at' => now(),
]);
NotifikasiPush::tugasBaru($pengiriman);
```

### 7.6 Konfirmasi tiba dengan radius (SupirController::tiba)

```
$jarak = Geo::km($lokasi['lat'], $lokasi['lng'], $pks->lat, $pks->lng);
$radius = config('tbs.radius_tiba_km');                 // 1 km
if ($jarak > $radius) {
    return back()->withErrors(['lokasi' => 'Posisi HP ... km dari PKS. Konfirmasi tiba hanya bisa dalam radius 1 km.']);
}
$tiba = now();
$nilai = MutuTbs::nilai(MutuTbs::umurJam($pengiriman->waktu_panen, $tiba), $pengiriman->fraksi);
$pengiriman->update([
    'status' => Pengiriman::TIBA, 'tiba_at' => $tiba,
    'jarak_tiba_km' => round($jarak, 2), 'umur_jam' => round($nilai['umur'], 2),
    'alb' => $nilai['alb'], 'status_mutu' => $nilai['status'],
]);
```

Radius 1 km dipilih karena titik UML berada di tengah kompleks pabrik, sedangkan gerbang dan jalan akses terjauh sekitar 1 km dari titik tersebut.

### 7.7 Membaca GPS perangkat (peta.js)

```
navigator.geolocation.getCurrentPosition(
  (pos) => selesai({ lat: pos.coords.latitude, lng: pos.coords.longitude,
                     akurasi: pos.coords.accuracy }),
  (err) => gagal(new Error(err.code === 1
      ? 'Izin lokasi ditolak. Izinkan akses lokasi di pengaturan browser.'
      : 'Lokasi HP tidak terbaca. Pastikan GPS aktif.')),
  { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 },
);
```

Browser hanya mengizinkan GPS pada alamat HTTPS atau localhost. Karena itu aplikasi dibagikan ke tim lewat Cloudflare Tunnel yang memberi alamat HTTPS.

### 7.8 Notifikasi Web Push (NotifikasiPush.php dan sw.js)

Server mengirim pesan terenkripsi ke layanan push browser (Google FCM untuk Chrome Android) memakai kunci VAPID. Langganan yang sudah dicabut HP otomatis dihapus.

```
$push = new WebPush(['VAPID' => [
    'subject' => config('tbs.vapid.subject'),
    'publicKey' => config('tbs.vapid.public'),
    'privateKey' => config('tbs.vapid.private'),
]], ['TTL' => 3600, 'urgency' => 'high'], new Client([...]));
foreach ($langganan as $l) {
    $push->queueNotification(Subscription::create([
        'endpoint' => $l->endpoint,
        'keys' => ['p256dh' => $l->p256dh, 'auth' => $l->auth],
    ]), json_encode($isi));
}
foreach ($push->flush() as $hasil) {
    if ($hasil->isSubscriptionExpired()) {
        LanggananPush::where('endpoint_hash', hash('sha256', $hasil->getEndpoint()))->delete();
    }
}
```

Di HP, service worker menampilkan pesan tersebut walaupun halaman aplikasi tidak terbuka:

```
self.addEventListener('push', (e) => {
  const d = e.data ? e.data.json() : {};
  e.waitUntil(self.registration.showNotification(d.judul || 'Tugas baru dari admin RAM', {
    body: d.pesan || '', tag: d.tag || 'tugas-baru',
    data: { url: d.url || '/supir' }, icon: '/ikon-192.png',
    vibrate: [200, 100, 200], requireInteraction: true,
  }));
});
```

### 7.9 Penyederhanaan service area (skrip 01, arcpy)

ArcMap 32 bit kehabisan memori bila 322 poligon disederhanakan sekaligus, sehingga proses dilakukan per PKS lalu digabung.

```
for fid in fasilitas:
    lapis = "sa_%d" % fid
    arcpy.MakeFeatureLayer_management(sa, lapis, '"FacilityID" = %d' % fid)
    keluar_fid = os.path.join(kerja, "sa_seder_%d" % fid)
    arcpy.SimplifyPolygon_cartography(lapis, keluar_fid, "POINT_REMOVE",
        toleransi + " Meters", "0 SquareMeters", "NO_CHECK", "NO_KEEP")
    bagian.append(keluar_fid)
arcpy.Merge_management(bagian, sa_seder)
```

## 8. Tampilan Web

Screenshot diambil dari uji otomatis: halaman admin pada layar laptop (1440 piksel) dan halaman supir pada layar HP (390 piksel).

![Halaman login](img/01_login.png)

![Kirim TBS: lokasi RAM terbaca dari GPS](img/02_kirim_lokasi.png)

![Rekomendasi 5 PKS dengan zona waktu tempuh, umur, ALB, dan status](img/03_rekomendasi.png)

![Tugas terkirim ke supir](img/04_terkirim.png)

![Notifikasi tugas baru di HP supir](img/05_supir_notifikasi.png)

![Detail tugas di HP supir](img/06_supir_tugas.png)

![Supir sudah berangkat, waktu berjalan](img/07_supir_berangkat.png)

![Monitoring perjalanan oleh admin RAM](img/08_monitoring.png)

![Konfirmasi tiba ditolak karena di luar radius 1 km](img/09_tiba_ditolak.png)

![Konfirmasi tiba diterima, status mutu tersimpan](img/10_tiba_diterima.png)

![Rekap perjalanan dan ketepatan model](img/11_rekap.png)

Tampilan menyesuaikan ukuran layar. Pada HP, tabel rekap dapat digeser ke samping dan isian form tersusun dua kolom atau satu kolom.

![Rekap di layar HP setelah perbaikan responsif](img_uji/04_rekap_hp_sesudah.png)

![Form Kirim TBS di layar tablet](img_uji/07_kirim_tablet_sesudah.png)

## 9. Pengujian

### 9.1 Uji alur otomatis

Skrip scripts/uji/alur_lengkap.mjs menjalankan Microsoft Edge tanpa layar melalui Playwright dengan lokasi GPS diemulasikan. Uji dijalankan tiga kali: lokal (8 Desember 2026), lewat Cloudflare Tunnel, dan setelah pengaturan dikembalikan ke mode normal (10 Desember 2026). Ketiganya lulus 12 dari 12 langkah.

Tabel: Hasil uji alur otomatis

| No | Langkah | Hasil |
|---|---|---|
| 1 | Login admin RAM | Lulus |
| 2 | Lokasi RAM terbaca dari GPS (0,538; 101,201, akurasi 12 m) | Lulus |
| 3 | Rekomendasi PKS dari service area (5 PKS) | Lulus |
| 4 | Tugas dikirim ke supir (PKS Sungai Galuh) | Lulus |
| 5 | Notifikasi tugas baru muncul di HP supir | Lulus |
| 6 | Supir konfirmasi Berangkat | Lulus |
| 7 | Monitoring menampilkan perjalanan | Lulus |
| 8 | Tiba ditolak di luar radius (HP 3,3 km dari PKS) | Lulus |
| 9 | Tiba diterima di dalam radius (sekitar 330 m), status Hijau | Lulus |
| 10 | Rekap memuat ketepatan model | Lulus |
| 11 | Ekspor CSV untuk Excel | Lulus |
| 12 | Supir tidak bisa membuka halaman admin (HTTP 403) | Lulus |

### 9.2 Uji tampilan responsif

Skrip scripts/uji/audit_responsif.mjs membuka 9 halaman pada tiga lebar layar (HP 375 piksel, tablet 768 piksel, laptop 1366 piksel) dan memeriksa apakah ada isi yang melewati lebar layar.

Tabel: Hasil uji responsif

| Pemeriksaan | Sebelum perbaikan | Sesudah perbaikan |
|---|---|---|
| Halaman rekap di HP dan tablet | Isi melewati lebar layar | Tidak ada |
| Form Kirim TBS di HP | Susunan isian belum menyesuaikan layar | Dua kolom, isian panjang selebar layar |
| Total halaman bermasalah (27 kombinasi) | 2 | 0 |

### 9.3 Uji coba tim

Aplikasi dibagikan ke anggota tim lewat Cloudflare Tunnel pada 9 sampai 10 Desember 2026.

Tabel: Hasil uji coba tim

| Pengujian | Hasil |
|---|---|
| Login akun supir Andi dari HP Android | Berhasil |
| Mode simulasi lokasi (klik peta) untuk uji di laptop tanpa GPS | Berhasil, 5 rekomendasi muncul |
| Perjalanan supir Andi ke PKS Inti Karya (19,19 km), radius uji diperbesar | Tiba diterima, status Hijau |
| Notifikasi saat halaman terbuka (service worker) | Masuk |
| Web Push ke HP Android Chrome saat browser ditutup | Masuk, dikonfirmasi pengguna |
| Web Push ke Microsoft Edge (Windows) | Masuk |

Setelah uji coba selesai, mode simulasi dimatikan, radius tiba dikembalikan ke 1 km, dan basis data diisi ulang dengan data contoh.

### 9.4 Ketepatan model waktu tempuh

Ketepatan zona diukur dari perjalanan yang sudah tiba dengan durasi minimal 5 menit:

- **Masuk rentang**: persentase durasi nyata yang berada di dalam rentang zona (misalnya 30 sampai 60 menit).
- **MAE**: rata-rata selisih mutlak durasi nyata dengan nilai tengah zona (menit).
- **MAPE**: rata-rata selisih mutlak dibagi durasi nyata (persen).

Pada data contoh seeder (4 perjalanan) hasilnya 75% masuk rentang, MAE 8,6 menit, dan MAPE 16,2%. Angka ini belum mewakili lapangan dan perlu dihitung ulang dari perjalanan RAM yang sebenarnya.

### 9.5 Kinerja

Indeks service area 14,1 MB dibaca sekali per permintaan. Cek zona pertama memerlukan sekitar 285 ms dan cek berikutnya sekitar 10 ms. Dari titik uji di Kecamatan Tapung, ke-46 PKS berada di salah satu zona, dengan 4 PKS di zona 0 sampai 30 menit. Browser hanya mengunduh berkas service area PKS yang dipilih (rata-rata 314 KB).

## 10. Cara Menjalankan

### 10.1 Menyiapkan data (bila data ArcMap berubah)

```
C:\Python27\ArcGIS10.8\python.exe scripts/data/01_arcpy_siapkan_data_web.py <folder 04_olah> <folder hasil> 50
python scripts/data/02_susun_data_web.py <folder hasil> .
```

### 10.2 Menjalankan aplikasi

```
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan tbs:vapid            (salin kunci VAPID ke .env)
php artisan serve
```

Untuk membagikan ke tim, jalankan scripts/jalankan_tunnel.ps1 di PowerShell. Skrip ini menyalakan server di port 8090 dan membuat alamat HTTPS sementara dari Cloudflare.

### 10.3 Pengaturan .env

Tabel: Pengaturan aplikasi di .env

| Kunci | Nilai normal | Keterangan |
|---|---|---|
| RAM_NAMA | RAM Mitra | Nama RAM di tampilan |
| SIMULASI_LOKASI | false | true: lokasi dipilih dengan klik peta (khusus uji) |
| RADIUS_TIBA_KM | 1 | Radius konfirmasi tiba dari titik PKS |
| VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY | hasil tbs:vapid | Kunci Web Push |
| DB_DATABASE | webgis_tbs | Nama basis data |

Akun uji dengan kata sandi "password": admin@ram.test (admin RAM), andi@ram.test, rudi@ram.test, dan joko@ram.test (supir).

## 11. Keterbatasan dan Pengembangan

- **Hosting tetap.** Cloudflare Tunnel memberi alamat sementara. Untuk dipakai RAM, aplikasi perlu dipasang di server ber-HTTPS.
- **Pembaruan Laravel.** Pemeriksaan composer audit menemukan 28 catatan keamanan pada versi Laravel yang terpasang dan perlu diperbarui sebelum hosting.
- **Uji lapangan.** Ketepatan zona baru diuji dengan data contoh. Perjalanan nyata RAM ke PKS diperlukan untuk menghitung MAE dan MAPE sebenarnya.
- **Kalibrasi kecepatan.** Kecepatan per kelas jalan masih asumsi. Bila selisih di lapangan besar, kecepatan dikalibrasi dan Service Area dibuat ulang.
- **Rute jalan.** Peta menampilkan garis lurus RAM ke PKS dan zona service area, bukan rute jalan yang diikuti truk.
- **Model ALB.** Parameter dari literatur, belum diuji dengan sampel laboratorium dari RAM mitra.

## Daftar Pustaka

Krisdiarto, A. W., & Sutiarso, L. (2016). Pengaruh tingkat kerusakan jalan perkebunan dan posisi tandan buah segar di bak truk terhadap kinerja angkutan kelapa sawit. Agritech, 36(2), 219-225.

Krisdiarto, A. W., Sutiarso, L., & Widodo, K. H. (2017). Optimasi kualitas tandan buah segar kelapa sawit dalam proses panen-angkut menggunakan model dinamis. Agritech, 37(1), 101-107. https://doi.org/10.22146/agritech.17015

Putra, I. A., Yuniasih, B., & Mawandha, H. G. (2021). Aplikasi sistem informasi geografis terhadap manajemen transportasi dari TPH ke PKS. Journal Agroista, 5(2), 53-60.

Sumber data: Universal Mill List; Trase, Indonesia Palm Oil Mills; Kabar Sawit (2023), daftar PKS berizin Kabupaten Kampar; Alf-Anas, batas-administrasi-indonesia (GitHub); OpenStreetMap contributors melalui Geofabrik (data 2 November 2026).
