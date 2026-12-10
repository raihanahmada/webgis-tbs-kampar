"""
Tahap 3 - Menyusun GeoJSON hasil ArcMap menjadi berkas yang dipakai aplikasi (Python 3, tanpa pustaka tambahan).

Masukan : folder keluaran 01_arcpy_siapkan_data_web.py
Keluaran (di dalam repo):
  public/data/pks_kampar.geojson               46 titik PKS
  public/data/batas_kecamatan_kampar.geojson   batas kecamatan
  public/data/service_area/<id_pks>.geojson    7 zona waktu tempuh per PKS (dibaca Leaflet saat PKS dipilih)
  resources/data/service_area_indeks.json      indeks ringkas untuk cek titik di dalam zona (dibaca Laravel)

Cara pakai:
  python 02_susun_data_web.py <folder_hasil_arcpy> <folder_repo>
"""
import json
import os
import sys

masuk, repo = sys.argv[1], sys.argv[2]
DES = 4  # 4 desimal derajat ~ 11 m, masih lebih halus dari toleransi Simplify 50 m


def baca(nama):
    with open(os.path.join(masuk, nama), encoding="utf-8") as f:
        return json.load(f)


def tulis(path, data):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False, separators=(",", ":"))
    return os.path.getsize(path)


def bulat_cincin(cincin):
    hasil = []
    for x, y in (c[:2] for c in cincin):
        t = [round(x, DES), round(y, DES)]
        if not hasil or hasil[-1] != t:
            hasil.append(t)
    return hasil if len(hasil) >= 4 else None


def daftar_poligon(geom):
    """Polygon/MultiPolygon -> [[cincin luar, lubang...], ...] dengan koordinat dibulatkan."""
    polys = [geom["coordinates"]] if geom["type"] == "Polygon" else geom["coordinates"]
    hasil = []
    for p in polys:
        cincin = [c for c in (bulat_cincin(r) for r in p) if c]
        if cincin:
            hasil.append(cincin)
    return hasil


def kunci(props, *nama):
    """Ambil nilai kolom tanpa peduli huruf besar/kecil."""
    peta = {k.lower(): v for k, v in props.items()}
    for n in nama:
        if n.lower() in peta:
            return peta[n.lower()]
    return None


# 1. PKS (46)
pks = baca("pks_46.geojson")
fitur_pks = []
for f in pks["features"]:
    p = f["properties"]
    x, y = f["geometry"]["coordinates"][:2]
    kap = kunci(p, "KAP_TON_JM")
    fitur_pks.append({
        "type": "Feature",
        "properties": {
            "id_pks": kunci(p, "ID_UML"),
            "nama": kunci(p, "PABRIK"),
            "perusahaan": kunci(p, "PERUSAHAAN"),
            "kecamatan": kunci(p, "KECAMATAN"),
            "kapasitas": int(float(kap)) if kap and str(kap).strip() else None,  # beberapa PKS kosong (" ")
        },
        "geometry": {"type": "Point", "coordinates": [round(x, 6), round(y, 6)]},
    })
id_pks = {f["properties"]["id_pks"] for f in fitur_pks}
ukuran = tulis(os.path.join(repo, "public/data/pks_kampar.geojson"), {"type": "FeatureCollection", "features": fitur_pks})
print("PKS: %d titik, %.1f KB" % (len(fitur_pks), ukuran / 1024))

# 2. Batas kecamatan
batas = baca("batas_kecamatan.geojson")
fitur_batas = []
for f in batas["features"]:
    nama = kunci(f["properties"], "kecamatan", "WADMKC", "NAMOBJ", "NAMA_KEC", "KECAMATAN")
    polys = daftar_poligon(f["geometry"])
    fitur_batas.append({
        "type": "Feature",
        "properties": {"kecamatan": nama},
        "geometry": {"type": "MultiPolygon", "coordinates": polys},
    })
ukuran = tulis(os.path.join(repo, "public/data/batas_kecamatan_kampar.geojson"),
               {"type": "FeatureCollection", "features": fitur_batas})
print("Batas kecamatan: %d poligon, %.1f KB" % (len(fitur_batas), ukuran / 1024))

# 3. Service area per PKS + indeks
sa = baca("service_area_sederhana.geojson")
per_pks, indeks = {}, {}
titik_total = 0
for f in sa["features"]:
    p = f["properties"]
    idp = str(kunci(p, "Name")).split(" : ")[0].strip()
    if idp not in id_pks:
        raise SystemExit("ID PKS %s di service area tidak ada di pks_46" % idp)
    dari, sampai = int(round(kunci(p, "FromBreak"))), int(round(kunci(p, "ToBreak")))
    polys = daftar_poligon(f["geometry"])
    xs = [c[0] for pl in polys for r in pl for c in r]
    ys = [c[1] for pl in polys for r in pl for c in r]
    titik_total += len(xs)
    per_pks.setdefault(idp, []).append({
        "type": "Feature",
        "properties": {"id_pks": idp, "dari": dari, "sampai": sampai},
        "geometry": {"type": "MultiPolygon", "coordinates": polys},
    })
    indeks.setdefault(idp, []).append({
        "dari": dari, "sampai": sampai,
        "bbox": [min(xs), min(ys), max(xs), max(ys)],
        "poligon": polys,
    })

folder_sa = os.path.join(repo, "public/data/service_area")
total_kb = 0
for idp, fitur in per_pks.items():
    fitur.sort(key=lambda f: f["properties"]["dari"])
    total_kb += tulis(os.path.join(folder_sa, idp + ".geojson"), {"type": "FeatureCollection", "features": fitur}) / 1024
for idp in indeks:
    indeks[idp].sort(key=lambda z: z["dari"])
ukuran = tulis(os.path.join(repo, "resources/data/service_area_indeks.json"), indeks)
print("Service area: %d PKS, %d zona, %d titik" % (len(per_pks), sum(len(v) for v in per_pks.values()), titik_total))
print("  per PKS: total %.1f MB, rata-rata %.0f KB per berkas" % (total_kb / 1024, total_kb / len(per_pks)))
print("  indeks : %.1f MB" % (ukuran / 1048576))
