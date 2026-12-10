// Prasyarat: server jalan, SIMULASI_LOKASI=true (lokasi admin dari klik peta), ada tugas #12.
// Cara pakai: node audit_responsif.mjs <url> <folder_screenshot>
// Audit responsif: setiap halaman di 3 ukuran layar, ukur luberan horizontal dan simpan screenshot.
import { chromium } from 'playwright-core';
import fs from 'node:fs';
const [U, OUT] = [process.argv[2], process.argv[3]];
fs.mkdirSync(OUT, { recursive: true });
const LAYAR = { hp: { width: 375, height: 812, isMobile: true, hasTouch: true }, tab: { width: 768, height: 1024, isMobile: true, hasTouch: true }, laptop: { width: 1366, height: 768 } };
const b = await chromium.launch({ channel: 'msedge', headless: true });

async function masuk(p, email) {
  await p.goto(U + '/login');
  if (await p.locator('input[name=email]').count()) {
    await p.fill('input[name=email]', email); await p.fill('input[name=password]', 'password');
    await p.click('button[type=submit]'); await p.waitForLoadState('networkidle');
  }
}
async function periksa(p, nama, layar) {
  await p.waitForTimeout(1200);
  const r = await p.evaluate(() => {
    const lebar = document.documentElement.clientWidth;
    const luber = [];
    for (const el of document.querySelectorAll('body *')) {
      const k = el.getBoundingClientRect();
      if (k.width && (k.right > lebar + 1 || k.left < -1) && !el.closest('.leaflet-container, .tabel-wadah')) {
        luber.push((el.tagName.toLowerCase() + (el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/).join('.') : '')) + ' ' + Math.round(k.left) + '..' + Math.round(k.right));
      }
    }
    const kecil = [...document.querySelectorAll('a, button, input, select, label.rekom')].filter((e) => { const k = e.getBoundingClientRect(); return k.width > 0 && k.height > 0 && k.height < 32 && !e.closest('.leaflet-container') && getComputedStyle(e).display !== 'inline'; }).length;
    const teksKecil = [...document.querySelectorAll('body *')].filter((e) => e.childNodes.length && [...e.childNodes].some((n) => n.nodeType === 3 && n.textContent.trim()) && parseFloat(getComputedStyle(e).fontSize) < 12 && !e.closest('.leaflet-container')).length;
    return { scroll: document.documentElement.scrollWidth, lebar, luber: [...new Set(luber)].slice(0, 6), kecil, teksKecil };
  });
  console.log(`${layar.padEnd(6)} ${nama.padEnd(16)} lebar ${r.lebar} scroll ${r.scroll}${r.scroll > r.lebar ? ' MELUBER' : ''} | target sentuh <32px: ${r.kecil} | teks <12px: ${r.teksKecil}${r.luber.length ? '\n        ' + r.luber.join('\n        ') : ''}`);
  await p.screenshot({ path: `${OUT}/${layar}_${nama}.png`, fullPage: true });
}

for (const [layar, opsi] of Object.entries(LAYAR)) {
  // admin
  const ca = await b.newContext({ viewport: { width: opsi.width, height: opsi.height }, isMobile: !!opsi.isMobile, hasTouch: !!opsi.hasTouch });
  const a = await ca.newPage();
  await a.goto(U + '/login'); await periksa(a, 'login', layar);
  await masuk(a, 'admin@ram.test'); await periksa(a, 'kirim', layar);
  await a.waitForSelector('.leaflet-tile-loaded', { timeout: 20000 }).catch(() => {});
  await a.locator('#peta').scrollIntoViewIfNeeded();
  await a.locator('#peta').click();   // tengah peta, peta digulir ke layar dulu
  await a.waitForFunction(() => document.getElementById('lat').value !== '');
  await a.click('button[name=cari]'); await a.waitForLoadState('networkidle'); await periksa(a, 'rekomendasi', layar);
  await a.goto(U + '/admin/kirim/12'); await periksa(a, 'terkirim', layar);
  await a.goto(U + '/admin/monitoring'); await periksa(a, 'monitoring', layar);
  await a.goto(U + '/admin/rekap'); await periksa(a, 'rekap', layar);
  await ca.close();
  // supir
  const cs = await b.newContext({ viewport: { width: opsi.width, height: opsi.height }, isMobile: !!opsi.isMobile, hasTouch: !!opsi.hasTouch });
  const s = await cs.newPage();
  await masuk(s, 'rudi@ram.test'); await periksa(s, 'supir_daftar', layar);
  const tugas = await s.$$eval('a.tugas-hp', (x) => x.map((e) => [e.href, e.textContent.includes('Dalam perjalanan') ? 'jalan' : e.textContent.includes('Belum berangkat') ? 'menunggu' : 'tiba']));
  const sudah = new Set();
  for (const [href, st] of tugas) { if (sudah.has(st)) continue; sudah.add(st); await s.goto(href); await periksa(s, 'supir_' + st, layar); }
  await cs.close();
}
await b.close();
