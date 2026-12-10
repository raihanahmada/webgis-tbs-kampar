# WebGIS Monitoring Waktu Tempuh TBS Kampar

Aplikasi web projek Sistem Informasi Geografis (Semester 5, Politeknik Caltex Riau) untuk merekomendasikan Pabrik Kelapa Sawit (PKS) tujuan dari lokasi RAM berdasarkan zona waktu tempuh, mencatat waktu berangkat dan tiba, serta memperkirakan umur TBS, kenaikan ALB, dan status mutu.

Teknologi: Laravel 13, MySQL, Leaflet.js. Data spasial (21 batas kecamatan, 46 PKS, 7 zona Service Area per PKS) disiapkan di ArcMap 10.8 (Network Analyst) lalu disederhanakan dan diekspor ke GeoJSON dengan arcpy (`scripts/data`).

Catatan pengerjaan lengkap (tahap data, keputusan desain, uji): `docs/DOKUMENTASI_PENGERJAAN.md`.

## Menjalankan di laptop

Kebutuhan: PHP 8.3+, Composer, Node.js, MySQL (misalnya dari XAMPP).

```bash
git clone <url-repo> webgis-tbs
cd webgis-tbs
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Buat database kosong `webgis_tbs` di MySQL (phpMyAdmin), sesuaikan `DB_USERNAME` dan `DB_PASSWORD` di `.env`, lalu:

```bash
php artisan migrate --seed
php artisan serve
```

Akun uji dari seeder (kata sandi semua `password`):

| Peran | Email |
|---|---|
| Admin RAM | `admin@ram.test` |
| Supir | `andi@ram.test`, `rudi@ram.test`, `joko@ram.test` |

Data spasial hasil ArcMap tim ada di `public/data` (peta) dan `resources/data/service_area_indeks.json` (cek zona di server), penjelasan dan cara membuat ulang di `public/data/README_DATA.md`. Parameter model (batas 16/24 jam, ALB awal per fraksi, laju ALB, radius tiba 1 km) di `config/tbs.php`.

Untuk mencoba tanpa GPS sungguhan (misalnya di laptop), isi `SIMULASI_LOKASI=true` di `.env`: lokasi diambil dari klik di peta.

Uji alur lengkap di browser (Edge, tanpa HP): `scripts/uji/alur_lengkap.mjs`, lihat bagian Uji di dokumentasi.

Aplikasi terbuka di http://localhost:8000. Geolokasi browser berjalan di `localhost`; di server wajib HTTPS.

Untuk dicoba tim dari HP (HTTPS, GPS, dan Web Push jalan), jalankan di PowerShell lalu bagikan alamat `https://....trycloudflare.com` yang muncul:

```powershell
.\scripts\jalankan_tunnel.ps1
```

Notifikasi Web Push butuh kunci VAPID di `.env` (buat dengan `php artisan tbs:vapid`). Di Windows, PHP perlu `OPENSSL_CONF` menunjuk ke `<folder php>\extras\ssl\openssl.cnf`; skrip tunnel mengisinya otomatis.

## Aturan kerja tim

- Setiap orang bekerja di branch sendiri, lalu buat Pull Request ke `main`.
- Jangan commit file `.env`, folder `vendor`, dan `node_modules`.
- Zona waktu aplikasi: Asia/Jakarta (WIB).
