# Data spasial web

Semua berkas berasal dari hasil ArcMap tim (`projekgis.mpk`, folder `commondata/04_olah`) dan dibaca langsung oleh peta Leaflet serta seeder (`php artisan db:seed`).
Koordinat WGS 1984 (EPSG:4326), dibulatkan 4 desimal (±11 m).

| Berkas | Isi | Sumber |
|---|---|---|
| `pks_kampar.geojson` | 46 titik PKS: `id_pks` (ID UML), `nama`, `perusahaan`, `kecamatan`, `kapasitas` | `pks_46.shp` (PO1000011194 Kencana Agro Persada tidak ikut Network Analyst) |
| `batas_kecamatan_kampar.geojson` | 21 poligon: `kecamatan` | `batas_utm.shp`, Simplify Polygon 20 m |
| `service_area/<id_pks>.geojson` | 7 zona per PKS: `dari`, `sampai` (menit), 0–30 … 180–240 | `service_area_utm.shp` (Service Area, Rings, menuju PKS), Simplify Polygon 50 m |

Indeks gabungan untuk cek titik di dalam zona ada di `resources/data/service_area_indeks.json` (dibaca Laravel, tidak diunduh browser).

## Membuat ulang

```bash
# 1. ArcMap 10.8 (arcpy): sederhanakan, proyeksikan ke WGS 1984, ekspor GeoJSON
C:\Python27\ArcGIS10.8\python.exe scripts/data/01_arcpy_siapkan_data_web.py <folder 04_olah> <folder hasil> 50

# 2. Python 3: pecah per PKS, susun indeks, salin ke repo
python scripts/data/02_susun_data_web.py <folder hasil> .

# 3. Isi ulang basis data
php artisan migrate:fresh --seed
```

Titik RAM tidak disimpan sebagai berkas: lokasi diambil dari GPS HP admin RAM saat input pengiriman, dan dari GPS HP supir saat Berangkat.
