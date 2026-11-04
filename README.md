# WebGIS Monitoring Waktu Tempuh TBS Kampar

Aplikasi web projek Sistem Informasi Geografis (Semester 5, Politeknik Caltex Riau) untuk merekomendasikan Pabrik Kelapa Sawit (PKS) tujuan dari lokasi RAM berdasarkan zona waktu tempuh, mencatat waktu berangkat dan tiba, serta memperkirakan umur TBS, kenaikan ALB, dan status mutu.

Teknologi: Laravel 13, MySQL, Leaflet.js. Data spasial (batas kecamatan, 47 PKS, zona Service Area) disiapkan di ArcMap lalu diekspor ke GeoJSON.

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

Data spasial (masih dummy) ada di `public/data`, penjelasannya di `public/data/README_DATA.md`. Parameter model (batas jam, laju ALB, radius tiba) di `config/tbs.php`.

Aplikasi terbuka di http://localhost:8000. Geolokasi browser berjalan di `localhost`; di server wajib HTTPS.

## Aturan kerja tim

- Setiap orang bekerja di branch sendiri, lalu buat Pull Request ke `main`.
- Jangan commit file `.env`, folder `vendor`, dan `node_modules`.
- Zona waktu aplikasi: Asia/Jakarta (WIB).
