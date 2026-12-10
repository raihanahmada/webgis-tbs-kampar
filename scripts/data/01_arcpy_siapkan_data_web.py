# -*- coding: utf-8 -*-
"""
Tahap 3 - Menyiapkan data ArcMap untuk web (dijalankan dengan Python ArcGIS 10.8).

Masukan : folder commondata/04_olah dari projekgis.mpk (hasil Network Analyst tim)
Keluaran: GeoJSON WGS 1984 di folder keluaran
  - service_area_sederhana.geojson  (Simplify Polygon, POINT_REMOVE)
  - batas_kecamatan.geojson
  - pks_46.geojson

Cara pakai:
  C:\\Python27\\ArcGIS10.8\\python.exe 01_arcpy_siapkan_data_web.py <folder_04_olah> <folder_keluaran> [toleransi_m]
"""
import os
import sys
import time

import arcpy

masuk, keluar = sys.argv[1], sys.argv[2]
# 50 m: setara ±7 detik perjalanan truk 25 km/jam, kecil dibanding lebar zona 30 menit
toleransi = sys.argv[3] if len(sys.argv) > 3 else "50"

arcpy.env.overwriteOutput = True
kerja = os.path.join(keluar, "kerja.gdb")
if not arcpy.Exists(kerja):
    arcpy.CreateFileGDB_management(keluar, "kerja.gdb")
wgs84 = arcpy.SpatialReference(4326)


def catat(teks):
    print(time.strftime("%H:%M:%S") + "  " + teks)


def jumlah_titik(fc):
    n = 0
    with arcpy.da.SearchCursor(fc, ["SHAPE@"]) as cur:
        for (g,) in cur:
            n += g.pointCount
    return n


def ke_geojson(fc, nama):
    """Proyeksikan ke WGS 1984 lalu ekspor dengan Features To JSON (opsi GeoJSON)."""
    if arcpy.Describe(fc).spatialReference.factoryCode == 4326:
        hasil_wgs = fc  # sudah WGS 1984 (Project ke sistem yang sama gagal: ERROR 000210)
    else:
        hasil_wgs = os.path.join(kerja, nama + "_wgs84")
        arcpy.Project_management(fc, hasil_wgs, wgs84)
    # ArcMap 10.8 hanya menerima ekstensi .json; isinya tetap GeoJSON karena opsi GEOJSON
    sementara = os.path.join(keluar, nama + ".json")
    tujuan = os.path.join(keluar, nama + ".geojson")
    for f in (sementara, tujuan):
        if os.path.exists(f):
            os.remove(f)
    arcpy.FeaturesToJSON_conversion(hasil_wgs, sementara, "NOT_FORMATTED", "NO_Z_VALUES", "NO_M_VALUES", "GEOJSON")
    os.rename(sementara, tujuan)
    catat("  -> %s (%.1f MB)" % (tujuan, os.path.getsize(tujuan) / 1048576.0))


# 1. Service area: sederhanakan di UTM 47N (meter) supaya toleransi bermakna
sa = os.path.join(masuk, "service_area_utm.shp")
catat("Service area asli: %d poligon, %d titik" % (int(arcpy.GetCount_management(sa)[0]), jumlah_titik(sa)))
sa_seder = os.path.join(kerja, "service_area_sederhana")
catat("Simplify Polygon POINT_REMOVE %s m, per PKS (ArcMap 32-bit kehabisan memori jika sekaligus) ..." % toleransi)
fasilitas = sorted(set(r[0] for r in arcpy.da.SearchCursor(sa, ["FacilityID"])))
bagian = []
for fid in fasilitas:
    lapis = "sa_%d" % fid
    arcpy.MakeFeatureLayer_management(sa, lapis, '"FacilityID" = %d' % fid)
    keluar_fid = os.path.join(kerja, "sa_seder_%d" % fid)
    arcpy.SimplifyPolygon_cartography(lapis, keluar_fid, "POINT_REMOVE", toleransi + " Meters", "0 SquareMeters",
                                      "NO_CHECK", "NO_KEEP")
    arcpy.Delete_management(lapis)
    bagian.append(keluar_fid)
catat("  %d PKS selesai, digabung (Merge) ..." % len(bagian))
arcpy.Merge_management(bagian, sa_seder)
for b in bagian:
    arcpy.Delete_management(b)
catat("Service area sederhana: %d poligon, %d titik" % (int(arcpy.GetCount_management(sa_seder)[0]), jumlah_titik(sa_seder)))
ke_geojson(sa_seder, "service_area_sederhana")

# 2. Batas kecamatan: sederhanakan 20 m
bt = os.path.join(masuk, "batas_utm.shp")
bt_seder = os.path.join(kerja, "batas_sederhana")
arcpy.SimplifyPolygon_cartography(bt, bt_seder, "POINT_REMOVE", "20 Meters", "0 SquareMeters", "RESOLVE_ERRORS", "NO_KEEP")
catat("Batas kecamatan: %d poligon, %d titik" % (int(arcpy.GetCount_management(bt_seder)[0]), jumlah_titik(bt_seder)))
ke_geojson(bt_seder, "batas_kecamatan")

# 3. Titik PKS yang dipakai Network Analyst (46). pks_46.shp di paket mpk tidak punya .prj,
#    koordinatnya lintang/bujur, jadi salinannya didefinisikan sebagai WGS 1984 (Define Projection).
pks = os.path.join(kerja, "pks_46")
arcpy.CopyFeatures_management(os.path.join(masuk, "pks_46.shp"), pks)
if arcpy.Describe(pks).spatialReference.name == "Unknown":
    ext = arcpy.Describe(pks).extent
    if not (-180 <= ext.XMin <= 180 and -90 <= ext.YMin <= 90):
        raise SystemExit("pks_46 tanpa sistem koordinat dan bukan lintang/bujur")
    arcpy.DefineProjection_management(pks, wgs84)
    catat("pks_46: sistem koordinat kosong, didefinisikan WGS 1984")
catat("PKS: %d titik" % int(arcpy.GetCount_management(pks)[0]))
ke_geojson(pks, "pks_46")
catat("Selesai.")
