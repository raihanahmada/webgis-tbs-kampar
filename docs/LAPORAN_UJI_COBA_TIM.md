# Laporan Uji Coba Tim WebGIS TBS Kampar

Uji coba aplikasi oleh tim dari HP masing-masing lewat internet, 8 Desember 2026 (±17.30–18.40 WIB). Pengaturan uji dikembalikan ke mode normal pada 10 Desember 2026.

Dokumen ini melanjutkan `DOKUMENTASI_PENGERJAAN.md` (tahap 3–5).

## 1. Tujuan

1. Mencoba alur lengkap admin RAM → supir dari HP sungguhan, bukan hanya uji otomatis di laptop.
2. Memastikan notifikasi tugas baru benar-benar masuk ke HP supir.
3. Memastikan tampilan pas di HP, tablet, dan laptop.

## 2. Persiapan

### 2.1 Membuka aplikasi ke internet

Aplikasi berjalan di laptop, lalu dibuka ke internet dengan **Cloudflare Tunnel** (quick tunnel, tanpa akun). Alamat yang dibagikan ke tim berbentuk `https://<acak>.trycloudflare.com`. Karena sudah HTTPS, GPS browser dan notifikasi bisa dipakai di HP.

| Langkah | Isi |
|---|---|
| Pasang `cloudflared` | `winget install --id Cloudflare.cloudflared` (versi 2026.12.0, dari rilis resmi Cloudflare) |
| Server Laravel | `php artisan serve --port=8090`, terpisah dari server pratinjau |
| Tunnel | `cloudflared tunnel --url http://127.0.0.1:8090` |
| Tautan https di balik tunnel | `trustProxies(at: '*')` di `bootstrap/app.php` |

Tanpa `trustProxies`, Laravel membuat tautan `http://` sehingga formulir dikirim lewat jalur tidak aman. Pengaturan ini tetap dipakai karena dibutuhkan juga saat hosting.

### 2.2 Pengaturan khusus uji

| Pengaturan (`.env`) | Normal | Saat uji | Alasan |
|---|---|---|---|
| `APP_DEBUG` | `true` | `false` | Pesan galat tidak membuka isi `.env` ke publik |
| `SIMULASI_LOKASI` | `false` | `true` | Anggota tim tidak berada di Kampar; lokasi dipilih dengan klik peta |
| `RADIUS_TIBA_KM` | `1` | `500` | Tombol Tiba bisa ditekan dari mana saja (lihat temuan 1) |

![Admin RAM memilih lokasi dengan klik peta (mode simulasi)](img_uji/01_admin_simulasi_lokasi.png)

### 2.3 Akun uji

Admin RAM `admin@ram.test`; supir `andi@ram.test`, `rudi@ram.test`, `joko@ram.test`. Kata sandi semua `password` (dari seeder, hanya untuk uji).

## 3. Temuan dan perbaikan

| No | Temuan dari tim | Penyebab | Perbaikan |
|---|---|---|---|
| 1 | Tombol **Tiba di PKS** ditolak, "masih di luar 1 km" | Benar sesuai aturan: titik yang diklik jauh dari PKS tujuan | Radius dijadikan pengaturan `RADIUS_TIBA_KM` di `.env` (bawaan 1 km), diisi 500 selama uji |
| 2 | **Notifikasi tidak masuk** ke HP Pak Andi | (a) Tugas yang dikirim admin ternyata ke Pak Rudi; (b) pengecekan tugas baru hanya jalan di halaman "Tugas saya", berhenti saat supir membuka detail tugas; (c) Android Chrome menolak `new Notification()` dari halaman | Banner + pengecekan dipasang di semua halaman supir; notifikasi lewat service worker (`public/sw.js`) |
| 3 | Notifikasi hanya masuk selama halaman terbuka | Belum ada push dari server | **Web Push** (lihat bagian 4) |
| 4 | Tampilan di HP dan tablet kurang rapi | Filter Rekap selebar 1.100 px membuat halaman mengecil; isian Waktu panen dan Fraksi terpotong; peta berada di bawah formulir | Tata letak responsif (lihat bagian 5) |

![Banner tugas baru tetap muncul di halaman detail tugas supir](img_uji/02_supir_banner_notifikasi.png)

## 4. Web Push

Setelah supir menekan **Aktifkan notifikasi**, HP didaftarkan ke layanan push bawaan browser (Google FCM untuk Chrome, Microsoft WNS untuk Edge, Apple untuk Safari) dan disimpan di tabel `langganan_push`. Saat admin menekan **Kirim ke HP supir**, server mengirim notifikasi ke semua HP supir itu, walaupun browser HP sedang ditutup.

| Bagian | Berkas |
|---|---|
| Pustaka | `minishlink/web-push` v11, `composer/ca-bundle` |
| Kunci VAPID | `.env` (`VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`), dibuat dengan `php artisan tbs:vapid` |
| Simpan langganan | `POST /supir/push` → `SupirController@langganan` |
| Kirim | `app/Services/NotifikasiPush.php`, dipanggil dari `KirimController@store` |
| Terima di HP | `public/sw.js` (event `push` dan `notificationclick`) |
| Pasang ke layar utama | `public/manifest.webmanifest`, `public/ikon-192.png`, `public/ikon-512.png` |

Kendala di laptop Windows dan penyelesaiannya:

| Galat | Penyebab | Penyelesaian |
|---|---|---|
| `Unable to create the key` | PHP Laragon tidak menemukan `openssl.cnf` | Variabel `OPENSSL_CONF` menunjuk ke `<folder php>\extras\ssl\openssl.cnf` saat server dijalankan |
| `Argument #3 ($client) must be of type ?ClientInterface` | Konstruktor `WebPush` v11 berubah (argumen ke-3 bukan lagi batas waktu) | Argumen ke-3 diisi klien Guzzle |
| `cURL error 77: error setting certificate file` | `curl.cainfo` di php.ini menunjuk berkas yang tidak ada | Klien Guzzle memakai daftar CA dari `composer/ca-bundle` |

Catatan: di iPhone (iOS 16.4 ke atas), Web Push hanya jalan bila situs sudah ditambahkan ke Home Screen dan dibuka dari ikon tersebut.

## 5. Tampilan responsif

Semua halaman diperiksa otomatis di HP 375 px, tablet 768 px, dan laptop 1366 px (`scripts/uji/audit_responsif.mjs`).

| Masalah | Layar | Perbaikan |
|---|---|---|
| Halaman Rekap meluber ke samping | HP, tablet | Tata letak kolom tanpa `flex-wrap`; filter turun baris dan mengisi lebar; tabel digeser di dalam kartu dengan petunjuk "geser tabel" |
| Isian Waktu panen dan Fraksi terpotong | HP, tablet | 4 kolom di laptop, 2 kolom di bawah 1.180 px, Waktu panen dan Fraksi selebar baris di bawah 520 px; teks fraksi dipersingkat |
| Peta jauh di bawah formulir | HP, tablet | Tautan "Lihat peta" di catatan mode simulasi |
| Tautan "Semua tugas" kecil | HP | Area sentuh diperbesar |

![Rekap di HP sebelum perbaikan: seluruh halaman mengecil](img_uji/03_rekap_hp_sebelum.png)

![Rekap di HP sesudah perbaikan](img_uji/04_rekap_hp_sesudah.png)

![Kirim TBS di HP sebelum perbaikan: Waktu panen dan Fraksi terpotong](img_uji/05_kirim_hp_sebelum.png)

![Kirim TBS di HP sesudah perbaikan](img_uji/06_kirim_hp_sesudah.png)

![Kirim TBS di tablet sesudah perbaikan](img_uji/07_kirim_tablet_sesudah.png)

## 6. Hasil uji

| Uji | Hasil |
|---|---|
| Alur lengkap otomatis lewat alamat tunnel (Edge, 12 langkah) | 12/12 lulus |
| Mode simulasi: klik peta → lokasi terisi → 5 rekomendasi PKS | Lulus |
| Banner + notifikasi service worker di halaman detail tugas | Lulus |
| Web Push dari server ke browser Edge (WNS) | Diterima |
| Web Push ke HP Pak Andi (Chrome, FCM), tugas #12 ke Mitra Bumi | **Masuk di HP** (dikonfirmasi tim) |
| Admin mengirim tugas lewat halaman web, push terkirim otomatis | Tanpa galat |
| Audit responsif, 9 halaman × 3 ukuran layar | 0 halaman meluber |

Data yang tercatat selama uji coba (dihapus saat pemulihan):

| No | Supir | PKS tujuan | Status akhir |
|---|---|---|---|
| #7 | Pak Andi | Inti Karya Plasma Perkasa | Tiba (titik klik 19,2 km dari PKS, diterima karena radius uji 500 km) |
| #8 | Pak Andi | Inti Karya Plasma Perkasa | Tiba (sama seperti #7) |
| #9 | Pak Rudi | Inti Karya Plasma Perkasa | Menunggu (tugas yang tidak sampai ke HP Pak Andi) |
| #10 | Pak Andi | Mitra Bumi | Menunggu |
| #11 | Pak Rudi | Mitra Bumi | Menunggu (uji push lewat halaman admin) |
| #12 | Pak Andi | Mitra Bumi | Menunggu (uji Web Push ke HP Pak Andi) |

## 7. Pemulihan setelah uji (10 Desember 2026)

| Yang dikembalikan | Keadaan sekarang |
|---|---|
| Cloudflare Tunnel dan server port 8090 | Mati; alamat `trycloudflare.com` lama tidak bisa dibuka lagi |
| `APP_DEBUG` | `true` |
| `SIMULASI_LOKASI` | `false` (lokasi dari GPS) |
| `RADIUS_TIBA_KM` | `1` |
| Basis data | `php artisan migrate:fresh --seed`: 6 contoh pengiriman, 4 akun, 46 PKS, 0 langganan push |

Pemeriksaan setelah pemulihan: uji alur lengkap di `http://127.0.0.1:8000` dengan GPS diemulasikan **12/12 lulus**. Lokasi RAM terbaca otomatis dari GPS, dan Tiba dari jarak 3,3 km ditolak karena radius kembali 1 km. Data dari uji ini juga dihapus lagi dengan seeder.

Yang **tetap dipertahankan** karena dipakai seterusnya: Web Push, perbaikan notifikasi, tampilan responsif, `trustProxies`, pengaturan `RADIUS_TIBA_KM`, kunci VAPID di `.env`, dan `cloudflared` yang terpasang di laptop.

## 8. Menjalankan uji coba tim lagi

1. Di `.env`, isi `SIMULASI_LOKASI=true` dan `RADIUS_TIBA_KM=500`, lalu `APP_DEBUG=false`.
2. Jalankan di PowerShell dari folder repo, lalu bagikan alamat `https://....trycloudflare.com` yang muncul:

```powershell
.\scripts\jalankan_tunnel.ps1
```

3. Setiap HP supir membuka halaman supir dan menekan **Aktifkan notifikasi** (alamat tunnel baru = daftar ulang).
4. Selesai uji: tekan Ctrl+C, kembalikan tiga pengaturan di langkah 1, lalu `php artisan migrate:fresh --seed`.

## 9. Catatan untuk tahap berikutnya

- Alamat tunnel bersifat sementara dan hanya hidup selama laptop menyala. Untuk dipakai RAM sungguhan perlu hosting tetap ber-HTTPS.
- `composer audit` menemukan 28 catatan keamanan pada versi Laravel yang terpasang. Perlu `composer update laravel/framework` sebelum hosting.
- Ganti kata sandi akun uji sebelum aplikasi dibuka untuk umum.
