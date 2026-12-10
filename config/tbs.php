<?php

// Parameter model WebGIS TBS Kampar.
// Sumber angka: dokumen "Parameter Estimasi Penurunan Kualitas TBS" (Parameter_ALB_TBS.pdf).
return [
    // Identitas RAM mitra (titik RAM diambil dari GPS HP, bukan data tetap).
    'nama_ram' => env('RAM_NAMA', 'RAM Mitra'),

    // Lokasi data spasial (GeoJSON) yang juga dibaca Leaflet.
    'data_path' => public_path('data'),

    // Indeks service area 46 PKS (hasil ArcMap yang disederhanakan) untuk cek titik di dalam zona.
    'service_area_path' => resource_path('data/service_area_indeks.json'),

    // Batas status mutu dari umur TBS sejak panen (jam).
    'batas_kuning_jam' => 16,   // ALB naik nyata pada penundaan 16–24 jam (Budiyanto dkk., 2005 dalam Krisdiarto & Sutiarso, 2016)
    'batas_merah_jam' => 24,    // TBS yang dipanen hari itu sebaiknya diolah hari itu (Hartono, 2012 dalam Putra dkk., 2021)

    // Estimasi ALB(t) = ALB awal + laju × t / 24.
    'alb_awal' => [1 => 1.7, 2 => 1.8, 3 => 2.1],   // ALB saat panen per fraksi (Krisdiarto dkk., 2017)
    'fraksi_bawaan' => 2,
    'laju_alb_per_hari' => 0.1,                       // kenaikan alami TBS utuh per 24 jam (Lubis, 1992 dalam Krisdiarto dkk., 2017)
    'batas_alb_merah' => 3.0,                         // batas ALB TBS masuk PKS 2–3 % (Mangoensoekarjo & Tojib, 2008)

    // PKS di luar zona terjauh service area (0–240 menit) tidak direkomendasikan.
    'maks_waktu_tempuh_menit' => 240,

    // Jumlah PKS yang ditampilkan sebagai rekomendasi.
    'jumlah_rekomendasi' => 5,

    // Konfirmasi tiba hanya diterima dalam radius ini dari titik PKS (km).
    // Titik UML ada di tengah kompleks pabrik; jalan akses terjauh dari titik PKS ±1 km (cek data tim).
    // Untuk uji coba bisa diperbesar lewat RADIUS_TIBA_KM di .env (kembalikan ke 1 saat uji lapangan).
    'radius_tiba_km' => (float) env('RADIUS_TIBA_KM', 1.0),

    // Akurasi GPS di atas batas ini diberi peringatan (meter).
    'akurasi_gps_maks_m' => 100,

    // Selang halaman supir mengecek tugas baru (detik).
    'selang_cek_detik' => 15,

    // Mode simulasi: lokasi dipilih dengan klik peta (untuk uji di laptop tanpa GPS).
    'simulasi_lokasi' => env('SIMULASI_LOKASI', false),

    // Web Push: kunci VAPID aplikasi (buat dengan: php artisan tbs:vapid). Kosong = hanya notifikasi selama halaman terbuka.
    'vapid' => [
        'subject' => env('VAPID_SUBJECT', 'mailto:admin@ram.test'),
        'public' => env('VAPID_PUBLIC_KEY'),
        'private' => env('VAPID_PRIVATE_KEY'),
    ],
];
