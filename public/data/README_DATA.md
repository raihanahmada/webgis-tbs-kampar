# Data spasial web

File di folder ini dibaca langsung oleh peta Leaflet dan oleh seeder (`php artisan db:seed`).
Semua koordinat WGS 1984 (EPSG:4326). Saat hasil ArcMap tersedia, ganti file dengan nama dan kolom yang sama, lalu jalankan `php artisan migrate:fresh --seed`.

| File | Isi | Status sekarang |
|---|---|---|
| `pks_kampar.geojson` | 47 titik PKS: `id_pks` (ID UML), `nama`, `perusahaan`, `kecamatan`, `kapasitas` | Titik asli dari data tim (UML) |
| `batas_kecamatan_kampar.geojson` | 21 poligon: `kecamatan` | Pengganti sementara dari BIG, disederhanakan |
| `ram_mitra.geojson` | 1 titik RAM mitra: `nama`, `kecamatan` | **Dummy** (0,640; 101,020) |
| `waktu_tempuh_ram_pks.csv` | `id_pks`, `waktu_mnt`, `jarak_km` | **Dummy**: jarak lurus × 1,3 pada 35 km/jam |
| `rute_ram_pks.geojson` | Garis RAM → PKS: `id_pks`, `waktu_mnt`, `jarak_km` | **Dummy**: garis berbelok, bukan rute jalan |
| `zona_waktu_ram.geojson` | Cincin zona: `menit_bawah`, `menit_atas` (0–30 … 180–240) | **Dummy**: lingkaran, bukan Service Area |

Pengganti dari ArcMap: `waktu_tempuh_ram_pks.csv` dan `rute_ram_pks.geojson` dari Closest Facility (RAM sebagai incident, 47 PKS sebagai facilities), `zona_waktu_ram.geojson` dari Service Area RAM.
