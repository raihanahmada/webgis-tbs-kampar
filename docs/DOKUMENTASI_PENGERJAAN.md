# Dokumentasi Pengerjaan WebGIS Monitoring TBS Kampar

Tahap 3 (ekspor data untuk web), tahap 4 (keputusan desain), dan tahap 5 (pengembangan web). Dikerjakan 8 Desember 2026.

Tahap 1 (pengumpulan data) dan tahap 2 (Network Analyst di ArcMap) sudah selesai dikerjakan tim di `projekgis.mpk`. Dokumen ini melanjutkan dari hasil tahap 2: `service_area_utm.shp`, `batas_utm.shp`, dan `pks_46.shp` di folder `commondata/04_olah`.

## 1. Perangkat yang dipakai

| Perangkat | Versi | Dipakai untuk |
|---|---|---|
| ArcGIS Desktop (ArcMap) + arcpy | 10.8, Python 2.7 | Simplify Polygon, Project, Features To JSON |
| Python | 3 | Menyusun GeoJSON per PKS dan indeks zona |
| PHP | 8.4 | Menjalankan Laravel |
| Laravel | 13 | Aplikasi web (server) |
| MariaDB (XAMPP) | 10.4 | Basis data `webgis_tbs` |
| Leaflet | 1.9.4 | Peta di browser |
| Node.js + Playwright + Microsoft Edge | | Uji alur otomatis dan screenshot |

## 2. Tahap 3: ekspor data untuk web

### 2.1 Masalah awal

Hasil Service Area dari ArcMap terlalu berat untuk web: 322 poligon (46 PKS × 7 zona) dengan **5.697.731 titik**. Jika diekspor langsung, berkasnya ratusan MB dan tidak bisa dibuka browser.

### 2.2 Langkah

Skrip `scripts/data/01_arcpy_siapkan_data_web.py` (arcpy, ArcMap 10.8):

1. **Simplify Polygon** service area, metode POINT_REMOVE, toleransi **50 m**, dikerjakan di UTM 47N supaya satuan meter. Diproses per PKS (7 poligon sekali jalan) lalu digabung dengan **Merge**.
2. **Simplify Polygon** batas kecamatan, toleransi 20 m.
3. **Define Projection** WGS 1984 untuk `pks_46.shp` (berkas .prj tidak ikut di paket mpk; koordinatnya sudah lintang/bujur).
4. **Project** ke WGS 1984 (EPSG:4326), lalu **Features To JSON** dengan opsi GeoJSON.

Skrip `scripts/data/02_susun_data_web.py` (Python 3):

1. Membulatkan koordinat ke 4 desimal (±11 m, masih lebih halus dari toleransi 50 m).
2. Memecah service area menjadi satu berkas per PKS (`public/data/service_area/<id_pks>.geojson`). Browser hanya mengunduh zona PKS yang sedang dipilih.
3. Menyusun indeks `resources/data/service_area_indeks.json` (zona + kotak batas per PKS) untuk cek titik di dalam zona di server.
4. Menyamakan atribut PKS: `id_pks` (ID UML), `nama`, `perusahaan`, `kecamatan`, `kapasitas`.

### 2.3 Hasil

| Data | Sebelum | Sesudah |
|---|---|---|
| Service area | 322 poligon, 5.697.731 titik | 322 poligon, 823.630 titik (−85,5%) |
| Berkas service area di browser | – | 46 berkas, rata-rata 314 KB (hanya 1 yang diunduh) |
| Batas kecamatan | 21 poligon | 21 poligon, 3.220 titik, 59 KB |
| PKS | 46 titik | 46 titik, 10 KB |

Toleransi 50 m setara ±7 detik perjalanan truk pada 25 km/jam, jadi tidak mengubah arti zona 30 menit.

PKS PO1000011194 (Kencana Agro Persada) tidak ikut, sama seperti di Network Analyst tim (46 dari 47 PKS).

### 2.4 Kendala dan penyelesaian

| Kendala | Penyebab | Penyelesaian |
|---|---|---|
| `ERROR 000426: Out Of Memory` saat Simplify Polygon | ArcMap 32-bit, 322 poligon sekaligus | Proses per PKS (46 kali × 7 poligon), lalu Merge |
| `ERROR 000814: Invalid file type` di Features To JSON | ArcMap 10.8 hanya menerima akhiran `.json` | Simpan `.json`, ganti nama ke `.geojson` |
| `ERROR 000517` / `000210` saat Project PKS | `pks_46.shp` tanpa .prj, dan Project ke sistem yang sama gagal | Define Projection WGS 1984, lewati Project bila sudah WGS 1984 |
| Toleransi 25 m masih 1.070.014 titik | Garis sungai/jalan rapat | Naikkan ke 50 m dan bulatkan 4 desimal |
| Kapasitas PKS berisi spasi kosong | Data UML tidak lengkap | Dibaca sebagai kosong (null) |

## 3. Tahap 4: keputusan desain

| Pertanyaan | Keputusan | Alasan |
|---|---|---|
| Titik RAM dari mana? | GPS HP (Geolocation API browser): HP admin RAM saat input, HP supir saat Berangkat | Sesuai arahan: RAM tidak disimpan sebagai titik tetap, dicek dari perangkat seperti Google Maps |
| Bagaimana memilih PKS? | Cek titik RAM masuk zona Service Area mana untuk tiap PKS (point in polygon), urutkan dari zona tercepat | Memakai langsung hasil Network Analyst tim, tanpa layanan rute luar |
| Estimasi waktu tempuh | Rentang zona (misalnya 30–60 menit). Batas atas dipakai untuk umur TBS paling lambat saat tiba | Service Area memang berupa rentang, bukan angka tunggal |
| Batas status mutu | Hijau < 16 jam, Kuning 16–24 jam, Merah > 24 jam atau ALB > 3% | Keputusan tim "Tetap 16 jam", sumber di `Parameter_ALB_TBS.pdf` |
| Estimasi ALB | ALB(t) = ALB awal fraksi + 0,1 × t / 24; ALB awal fraksi 1/2/3 = 1,7/1,8/2,1% | Krisdiarto dkk. (2017), Lubis (1992) |
| Radius konfirmasi tiba | 1,0 km dari titik PKS | Titik UML ada di tengah kompleks pabrik; gerbang/jalan akses terjauh ±1 km |
| Notifikasi ke supir | Web Push (kunci VAPID) saat admin kirim tugas, ditambah cek server tiap 15 detik selama halaman terbuka | Web Push tetap masuk walau browser HP ditutup; gratis, memakai layanan push bawaan browser tanpa akun tambahan |
| Tampilan rute | Garis lurus putus-putus RAM → PKS + zona service area PKS terpilih | Tidak ada mesin rute; diberi keterangan "garis lurus, bukan rute jalan" |
| Ketepatan model | % durasi nyata masuk rentang zona, MAE dan MAPE terhadap tengah zona; perjalanan < 5 menit tidak dihitung | MAPE membagi dengan durasi nyata; perjalanan sangat singkat bukan data wajar |

## 4. Tahap 5: pengembangan web

### 4.1 Alur sistem

1. **Admin RAM** membuka halaman Kirim TBS. Lokasi diambil dari GPS HP/laptop.
2. Admin memilih supir, mengisi plat, tonase, waktu panen tandan tertua, dan fraksi, lalu menekan **Cari PKS tujuan**.
3. Sistem menampilkan 5 PKS dengan zona tercepat, umur TBS paling lambat saat tiba, estimasi ALB, dan status warna. Admin memilih PKS lalu **Kirim ke HP supir**.
4. **Supir** menerima notifikasi tugas baru, membuka tugas, dan menekan **Berangkat** (lokasi HP dicatat, timer mulai).
5. Admin memantau di **Monitoring**: waktu berjalan, perkiraan tiba paling lambat, perkiraan status, dan peta.
6. Di PKS, supir menekan **Tiba di PKS**. Sistem menolak bila HP lebih dari 1 km dari PKS. Bila diterima, umur TBS, ALB, dan status dihitung dan disimpan.
7. Admin melihat **Rekap**, ketepatan model, dan mengekspor CSV untuk Excel.

### 4.2 Perubahan basis data

Migrasi `2026_12_08_000001_asal_gps_dan_fraksi.php`:

- Tabel `pengiriman` ditambah `fraksi`, `asal_lat`, `asal_lng`, `asal_akurasi_m`, `estimasi_dari_menit`.
- Tabel `pks` dibuang kolom `waktu_menit` dan `jarak_km` (dulu dari titik RAM tetap; sekarang dihitung dari GPS).

### 4.3 Berkas utama

| Berkas | Isi |
|---|---|
| `app/Services/ServiceArea.php` | Cek titik di dalam zona (ray casting, lubang poligon, saring kotak batas) |
| `app/Services/Rekomendasi.php` | Daftar PKS terurut dari zona tercepat |
| `app/Services/MutuTbs.php` | Umur TBS, estimasi ALB, status warna |
| `app/Http/Controllers/Admin/*` | Kirim, Monitoring, Rekap + ekspor CSV |
| `app/Http/Controllers/SupirController.php` | Daftar tugas, cek tugas baru, Berangkat, Tiba (cek radius) |
| `resources/views/admin/*`, `resources/views/supir/*` | Tampilan admin (laptop) dan supir (HP) |
| `public/js/peta.js` | Peta Leaflet: batas kecamatan, PKS, zona, garis, pembaca GPS |
| `config/tbs.php` | Semua parameter model beserta sumbernya |
| `database/seeders/DatabaseSeeder.php` | Akun uji dan 6 contoh pengiriman dengan zona bervariasi |

### 4.4 Notifikasi ke HP supir

Uji pertama dari tim: notifikasi tidak masuk. Penyebabnya tiga:

1. Pengecekan tugas baru hanya berjalan di halaman "Tugas saya"; begitu supir membuka detail tugas, pengecekan berhenti.
2. Android Chrome menolak `new Notification()` dari halaman; notifikasi harus lewat service worker.
3. Tanpa push dari server, notifikasi hanya masuk selama halaman terbuka.

Perbaikan:

- `resources/views/supir/_notif.blade.php` dipasang di semua halaman supir: banner, getar, notifikasi lewat service worker (`public/sw.js`), dan cek ulang saat layar HP dinyalakan.
- **Web Push**: setelah supir menekan "Aktifkan notifikasi", HP didaftarkan ke layanan push browser (FCM untuk Chrome, WNS untuk Edge, Apple untuk Safari) dan disimpan di tabel `langganan_push`. Saat admin menekan "Kirim ke HP supir", `app/Services/NotifikasiPush.php` mengirim notifikasi ke semua HP supir tersebut. Pustaka: `minishlink/web-push`.
- `public/manifest.webmanifest` + ikon: aplikasi bisa dipasang ke layar utama HP. Di iPhone (iOS 16.4 ke atas), Web Push hanya jalan bila aplikasi sudah ditambahkan ke Home Screen.

Kendala di laptop Windows: PHP Laragon tidak menemukan `openssl.cnf` (kunci EC gagal dibuat) dan `curl.cainfo` di php.ini menunjuk berkas yang tidak ada. Diselesaikan dengan variabel `OPENSSL_CONF` saat server dijalankan (`scripts/jalankan_tunnel.ps1` mengisinya otomatis) dan daftar CA dari `composer/ca-bundle`.

Uji: browser Edge didaftarkan sebagai Pak Rudi, server mengirim push, notifikasi diterima. Admin mengirim tugas lewat halaman web, push terkirim tanpa galat.

### 4.5 Berbagi ke tim (Cloudflare Tunnel)

Untuk dicoba tim dari HP, aplikasi di laptop dibuka ke internet dengan Cloudflare Tunnel (`cloudflared`, tanpa akun). Alamatnya `https://<acak>.trycloudflare.com`, sudah HTTPS sehingga GPS browser dan Web Push bisa dipakai. Pengaturan pendukung:

- `trustProxies` di `bootstrap/app.php` agar Laravel membuat tautan https di balik tunnel.
- `APP_DEBUG=false` agar pesan galat tidak membuka isi `.env` ke publik.
- Untuk uji coba: `SIMULASI_LOKASI=true` (lokasi dari klik peta) dan `RADIUS_TIBA_KM=500` (Tiba bisa dari mana saja). Kembalikan ke `false` dan `1` saat uji lapangan.

Alamat tunnel hanya hidup selama laptop menyala dan skrip berjalan, dan berganti setiap kali dijalankan ulang. Jalannya uji coba tim dan pemulihan pengaturannya dicatat di `LAPORAN_UJI_COBA_TIM.md`.

### 4.6 Tampilan responsif (HP, tablet, laptop)

Semua halaman diperiksa otomatis di tiga ukuran layar, yaitu HP 375 px, tablet 768 px, dan laptop 1366 px (`scripts/uji/audit_responsif.mjs`). Yang diukur: halaman meluber ke samping, tombol terlalu kecil untuk disentuh, dan teks di bawah 12 px.

| Masalah | Layar | Perbaikan |
|---|---|---|
| Halaman Rekap meluber (filter selebar 1.100 px), seluruh halaman tampil mengecil | HP, tablet | Tata letak kolom tanpa `flex-wrap`; filter turun baris dan mengisi lebar; tabel digeser di dalam kartu dengan petunjuk "geser tabel" |
| Isian Waktu panen dan Fraksi terpotong (4 kolom terlalu sempit) | HP, tablet | 4 kolom di laptop, 2 kolom di bawah 1.180 px, Waktu panen dan Fraksi selebar baris di bawah 520 px; teks fraksi dipersingkat |
| Peta ada di bawah formulir, padahal mode simulasi minta klik peta | HP, tablet | Tautan "Lihat peta" di catatan simulasi (disembunyikan di laptop) |
| Tautan "Semua tugas" kecil untuk disentuh | HP | Area sentuh diperbesar |

Hasil: 0 halaman meluber di ketiga ukuran. Sisa elemen kecil hanya tombol radio/centang yang berada di dalam label besar, jadi tetap mudah disentuh.

### 4.7 Kinerja

Indeks service area 14 MB dibaca sekali per permintaan: cek pertama ±285 ms, cek berikutnya ±10 ms. Dari titik uji di Kec. Tapung, ke-46 PKS masuk salah satu zona (4 PKS di zona 0–30 menit).

## 5. Uji

Uji otomatis `scripts/uji/alur_lengkap.mjs` menjalankan Microsoft Edge tanpa layar (Playwright), dengan lokasi GPS diemulasikan. Admin di layar laptop 1440 px, supir di layar HP 390 px.

| No | Langkah | Hasil |
|---|---|---|
| 1 | Login admin RAM | Lulus |
| 2 | Lokasi RAM terbaca dari GPS (0,538; 101,201, akurasi ±12 m) | Lulus |
| 3 | Rekomendasi PKS dari service area (5 PKS) | Lulus |
| 4 | Tugas dikirim ke supir (Sungai Galuh) | Lulus |
| 5 | Notifikasi tugas baru muncul di HP supir | Lulus |
| 6 | Supir konfirmasi Berangkat | Lulus |
| 7 | Monitoring menampilkan perjalanan | Lulus |
| 8 | Tiba ditolak di luar radius (HP 3,3 km dari PKS) | Lulus |
| 9 | Tiba diterima di dalam radius (±330 m), status Hijau | Lulus |
| 10 | Rekap memuat ketepatan model | Lulus |
| 11 | Ekspor CSV untuk Excel | Lulus |
| 12 | Supir tidak bisa membuka halaman admin (HTTP 403) | Lulus |

**12 dari 12 langkah lulus.** Ketepatan model pada data contoh: 75% durasi masuk rentang zona, MAE 8,6 menit, MAPE 16,2% (data seeder, bukan data lapangan).

### Screenshot

![Login](img/01_login.png)

![Lokasi RAM dari GPS](img/02_kirim_lokasi.png)

![Rekomendasi PKS](img/03_rekomendasi.png)

![Tugas terkirim](img/04_terkirim.png)

![Notifikasi di HP supir](img/05_supir_notifikasi.png)

![Tugas di HP supir](img/06_supir_tugas.png)

![Supir berangkat](img/07_supir_berangkat.png)

![Monitoring admin](img/08_monitoring.png)

![Tiba ditolak di luar radius](img/09_tiba_ditolak.png)

![Tiba diterima](img/10_tiba_diterima.png)

![Rekap](img/11_rekap.png)

## 6. Cara menjalankan ulang

```bash
# data (hanya bila data ArcMap berubah)
C:\Python27\ArcGIS10.8\python.exe scripts/data/01_arcpy_siapkan_data_web.py <folder 04_olah> <folder hasil> 50
python scripts/data/02_susun_data_web.py <folder hasil> .

# aplikasi (MySQL XAMPP menyala, database webgis_tbs sudah dibuat)
composer install
php artisan migrate:fresh --seed
php artisan serve

# bagikan ke tim lewat Cloudflare Tunnel (PowerShell)
.\scripts\jalankan_tunnel.ps1

# kunci Web Push baru (sekali saja, salin ke .env)
php artisan tbs:vapid

# uji otomatis (dari folder yang punya node_modules/playwright-core)
node alur_lengkap.mjs docs/img
```

Akun uji (kata sandi `password`): `admin@ram.test`, `andi@ram.test`, `rudi@ram.test`, `joko@ram.test`.

## 7. Yang belum dikerjakan

- **Hosting tetap dengan HTTPS.** Cloudflare Tunnel cukup untuk uji tim, tetapi alamatnya sementara. Untuk dipakai RAM sungguhan, aplikasi perlu diunggah ke server ber-HTTPS.
- **Pembaruan Laravel.** `composer audit` menemukan 28 catatan keamanan pada versi Laravel yang terpasang; perlu `composer update laravel/framework` sebelum hosting.
- **Uji lapangan.** Ketepatan zona baru diuji dengan data contoh. Perlu perjalanan nyata RAM → PKS untuk menghitung MAE/MAPE sebenarnya.
- **Kecepatan jalan di Network Analyst** masih asumsi tim. Bila data lapangan menunjukkan selisih besar, kecepatan per kelas jalan perlu dikalibrasi ulang dan tahap 3 dijalankan lagi.
- **Identitas RAM mitra** (nama dan jumlah RAM) belum ada. Sementara memakai nama "RAM Mitra" dari `.env`.
- `Alur_Sistem_Revisi.md` (21 Oktober) masih menulis batas 12 jam; keputusan terbaru 16 jam.
