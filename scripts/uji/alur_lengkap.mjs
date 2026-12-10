// Uji alur lengkap WebGIS TBS Kampar di browser (Playwright + Microsoft Edge), sekaligus mengambil screenshot dokumentasi.
// Lokasi HP diemulasikan dengan fitur geolocation Playwright, jadi tidak perlu HP sungguhan.
//
// Prasyarat: server jalan di http://127.0.0.1:8000 (atau isi URL_APP) dan basis data baru diisi (php artisan migrate:fresh --seed).
// Cara pakai: node alur_lengkap.mjs <folder_screenshot>
// (jalankan dari folder yang berisi node_modules/playwright-core)
import { chromium } from 'playwright-core';
import fs from 'node:fs';
import path from 'node:path';

const URL = process.env.URL_APP || 'http://127.0.0.1:8000';
const OUT = process.argv[2] || 'screenshot';
const ASAL = { latitude: 0.5380, longitude: 101.2010, accuracy: 12 }; // sama dengan titik asal seeder
fs.mkdirSync(OUT, { recursive: true });

const hasil = [];
function catat(langkah, ok, ket = '') {
  hasil.push({ langkah, ok, ket });
  console.log((ok ? 'LULUS ' : 'GAGAL ') + langkah + (ket ? ' — ' + ket : ''));
}
async function foto(page, nama, penuh = false) {
  await page.screenshot({ path: path.join(OUT, nama + '.png'), fullPage: penuh });
}
async function tungguPeta(page) {
  await page.waitForSelector('.leaflet-tile-loaded', { timeout: 20000 }).catch(() => {});
  await page.waitForTimeout(1500);
}
async function masuk(page, email) {
  await page.goto(URL + '/login');
  await page.fill('input[name=email]', email);
  await page.fill('input[name=password]', 'password'); // akun uji dari seeder
  await page.click('button[type=submit]');
  await page.waitForLoadState('networkidle');
}

const browser = await chromium.launch({ channel: 'msedge', headless: true });
try {
  // ---------- Admin RAM (laptop) ----------
  const admin = await browser.newContext({ viewport: { width: 1440, height: 900 }, geolocation: ASAL, permissions: ['geolocation'], locale: 'id-ID', timezoneId: 'Asia/Jakarta' });
  const a = await admin.newPage();
  await a.goto(URL + '/login');
  await foto(a, '01_login');
  await masuk(a, 'admin@ram.test');
  catat('Login admin RAM', a.url().includes('/admin/kirim'), a.url());

  await tungguPeta(a);
  await a.waitForFunction(() => document.getElementById('lat').value !== '', null, { timeout: 15000 });
  catat('Lokasi RAM terbaca dari GPS', true, await a.textContent('#teks-lokasi'));
  await foto(a, '02_kirim_lokasi');

  await a.click('button[name=cari]');
  await a.waitForLoadState('networkidle');
  const jmlRekom = await a.locator('label.rekom').count();
  catat('Rekomendasi PKS dari service area', jmlRekom > 0, jmlRekom + ' PKS');
  await tungguPeta(a);
  await foto(a, '03_rekomendasi', true);

  const idPks = await a.inputValue('input[name=pks_id]:checked');
  const pks = await a.evaluate(async (id) => {
    const d = await (await fetch('/data/pks_kampar.geojson')).json();
    const f = d.features.find((x) => x.properties.id_pks === id);
    return { lat: f.geometry.coordinates[1], lng: f.geometry.coordinates[0], nama: f.properties.nama };
  }, idPks);
  await a.click('button:has-text("Kirim ke HP supir")');
  await a.waitForLoadState('networkidle');
  catat('Tugas dikirim ke supir', /\/admin\/kirim\/\d+/.test(a.url()), pks.nama);
  await tungguPeta(a);
  await foto(a, '04_terkirim');

  // ---------- Supir (HP) ----------
  const supirCtx = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, geolocation: ASAL, permissions: ['geolocation', 'notifications'], locale: 'id-ID', timezoneId: 'Asia/Jakarta' });
  const s = await supirCtx.newPage();
  await masuk(s, 'andi@ram.test');
  await s.waitForSelector('#notif-baru:not([hidden])', { timeout: 20000 });
  catat('Notifikasi tugas baru muncul di HP supir', true, await s.textContent('#notif-pesan'));
  await foto(s, '05_supir_notifikasi', true);

  await s.click('#notif-baru');
  await s.waitForLoadState('networkidle');
  await tungguPeta(s);
  await foto(s, '06_supir_tugas', true);

  await s.click('form[action$="/berangkat"] button');
  const berangkat = await s.waitForSelector('text=Berangkat tercatat', { timeout: 20000 }).then(() => true, () => false);
  catat('Supir konfirmasi Berangkat', berangkat);
  await tungguPeta(s);
  await foto(s, '07_supir_berangkat', true);

  // ---------- Monitoring admin ----------
  await a.goto(URL + '/admin/monitoring');
  await tungguPeta(a);
  catat('Monitoring menampilkan perjalanan', (await a.textContent('body')).includes('Dalam perjalanan'));
  await foto(a, '08_monitoring', true);

  // ---------- Tiba: ditolak di luar radius, diterima di PKS ----------
  await supirCtx.setGeolocation(ASAL);
  await s.click('form[action$="/tiba"] button');
  await s.waitForLoadState('networkidle');
  const tolak = await s.locator('.pesan-galat').textContent().catch(() => '');
  catat('Tiba ditolak di luar radius 1 km', tolak.includes('radius'), tolak.trim());
  await tungguPeta(s);
  await foto(s, '09_tiba_ditolak', true);

  await supirCtx.setGeolocation({ latitude: pks.lat + 0.003, longitude: pks.lng, accuracy: 10 }); // ±330 m dari titik PKS
  await s.click('form[action$="/tiba"] button');
  await s.waitForLoadState('networkidle');
  const status = await s.locator('.kartu-sorot .chip').first().textContent().catch(() => '');
  catat('Tiba diterima di dalam radius', ['Hijau', 'Kuning', 'Merah'].includes(status.trim()), 'status ' + status.trim());
  await tungguPeta(s);
  await foto(s, '10_tiba_diterima', true);

  // ---------- Rekap dan ekspor ----------
  await a.goto(URL + '/admin/rekap');
  await a.waitForLoadState('networkidle');
  catat('Rekap memuat MAE/MAPE', (await a.textContent('body')).includes('MAPE'));
  await foto(a, '11_rekap', true);
  const [unduh] = await Promise.all([a.waitForEvent('download'), a.click('a[href*="rekap/ekspor"]')]);
  const csv = path.join(OUT, '..', 'contoh_rekap.csv');
  await unduh.saveAs(csv);
  const baris = fs.readFileSync(csv, 'utf8').trim().split('\n');
  catat('Ekspor CSV untuk Excel', baris.length > 1, (baris.length - 1) + ' baris data');

  // ---------- Hak akses ----------
  const r = await s.goto(URL + '/admin/monitoring');
  catat('Supir tidak bisa membuka halaman admin', r.status() === 403, 'HTTP ' + r.status());
} catch (e) {
  catat('Kesalahan tak terduga', false, e.message.split('\n')[0]);
} finally {
  await browser.close();
  fs.writeFileSync(path.join(OUT, '..', 'hasil_uji.json'), JSON.stringify(hasil, null, 2));
  const gagal = hasil.filter((h) => !h.ok).length;
  console.log(`\n${hasil.length - gagal}/${hasil.length} langkah lulus`);
  process.exitCode = gagal ? 1 : 0;
}
