<?php

// Parameter model WebGIS TBS Kampar.
return [
    // Lokasi data spasial (GeoJSON/CSV) yang juga dibaca Leaflet.
    'data_path' => public_path('data'),

    // Batas status mutu dari umur TBS sejak panen (jam).
    'batas_kuning_jam' => 12,   // peringatan dini, ditetapkan peneliti
    'batas_merah_jam' => 24,    // Permentan 13/2024

    // Kenaikan minimum ALB buah per 24 jam (%).
    'laju_alb_per_hari' => 0.21,

    // PKS dengan waktu tempuh di atas batas ini tidak direkomendasikan (menit).
    'maks_waktu_tempuh_menit' => 240,

    // Jumlah PKS yang ditampilkan sebagai rekomendasi.
    'jumlah_rekomendasi' => 5,

    // Konfirmasi tiba hanya diterima dalam radius ini dari titik PKS (km).
    'radius_tiba_km' => 1.0,

    // Mode simulasi: supir bisa memilih posisi buatan (untuk uji di laptop tanpa GPS).
    'simulasi_lokasi' => env('SIMULASI_LOKASI', false),
];
