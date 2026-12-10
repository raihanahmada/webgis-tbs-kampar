/* Peta Leaflet WebGIS TBS Kampar: batas kecamatan, PKS, lokasi asal (GPS HP), zona service area, garis asal → PKS. */
(function () {
  const WARNA = { pks: '#7C8A82', sorot: '#1F5135', pilih: '#2F6FB3', asal: '#E07A1F', garis: '#2F6FB3' };
  // zona 0–30 paling gelap, 180–240 paling terang
  const ZONA = { 30: '#0B5D3B', 60: '#2E7D4F', 90: '#5B9A5F', 120: '#8DB870', 150: '#BFD48A', 180: '#E3E3A0', 240: '#F2EBC4' };
  const STATUS = { Hijau: '#1F7A3F', Kuning: '#C98A00', Merah: '#B3261E' };
  const cache = {};

  function muat(url) {
    if (!cache[url]) cache[url] = fetch(url).then((r) => { if (!r.ok) throw new Error(url); return r.json(); });
    return cache[url];
  }

  function judul(teks) {
    return (teks || '').toLowerCase().replace(/\b\w/g, (h) => h.toUpperCase());
  }

  function ikonAsal() {
    return L.divIcon({ className: '', html: '<div class="penanda-ram"></div>', iconSize: [18, 18], iconAnchor: [9, 9] });
  }

  /**
   * opsi: {
   *   asal: [lat, lng] | null      lokasi RAM dari GPS HP
   *   sorot: [id_pks]              PKS rekomendasi
   *   pilih: id_pks | null         PKS tujuan (garis + zona service area-nya)
   *   zona: bool                   tampilkan zona service area PKS dipilih
   *   garis: [{asal, pks, label, jalan, status}]  pengiriman aktif (monitoring)
   *   fokus: 'asal' | 'pilih' | 'garis' | 'kampar'
   *   klik: function(latlng)       dipanggil saat peta diklik (mode simulasi)
   * }
   */
  async function buat(elId, opsi = {}) {
    const map = L.map(elId, { zoomControl: true });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 18,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> · Zona: ArcMap Network Analyst',
    }).addTo(map);

    const [batas, pks] = await Promise.all([
      muat('/data/batas_kecamatan_kampar.geojson'), muat('/data/pks_kampar.geojson'),
    ]);

    const lapBatas = L.geoJSON(batas, {
      style: { color: '#55605A', weight: 1, fill: false, dashArray: '4 3' },
      onEachFeature: (f, l) => l.bindTooltip('Kec. ' + judul(f.properties.kecamatan), { sticky: true }),
    }).addTo(map);
    const overlay = { 'Batas kecamatan': lapBatas };

    const lapZona = L.layerGroup().addTo(map);
    const lapGaris = L.layerGroup().addTo(map);
    const lapPks = L.layerGroup().addTo(map);
    overlay['Zona waktu tempuh'] = lapZona;
    overlay['PKS'] = lapPks;

    const penanda = {};
    const sorot = new Set(opsi.sorot || []);
    let dipilih = opsi.pilih || null;
    let asal = opsi.asal || null;
    let penandaAsal = null;

    function gaya(id) {
      if (id === dipilih) return { radius: 9, color: '#fff', weight: 2, fillColor: WARNA.pilih, fillOpacity: 1 };
      if (sorot.has(id)) return { radius: 8, color: '#fff', weight: 2, fillColor: WARNA.sorot, fillOpacity: 1 };
      return { radius: 5, color: '#fff', weight: 1, fillColor: WARNA.pks, fillOpacity: 0.9 };
    }

    pks.features.forEach((f) => {
      const p = f.properties;
      const [lng, lat] = f.geometry.coordinates;
      penanda[p.id_pks] = L.circleMarker([lat, lng], gaya(p.id_pks))
        .bindPopup('<b>' + judul(p.nama) + '</b><br>Kec. ' + judul(p.kecamatan) + (p.kapasitas ? '<br>' + p.kapasitas + ' ton/jam' : ''))
        .addTo(lapPks);
    });

    async function gambarZona(id) {
      lapZona.clearLayers();
      if (!opsi.zona || !id) return;
      const data = await muat('/data/service_area/' + id + '.geojson');
      if (dipilih !== id) return; // pilihan berganti selama memuat
      L.geoJSON(data, {
        style: (f) => ({ color: ZONA[f.properties.sampai] || '#888', weight: 0.6, fillColor: ZONA[f.properties.sampai] || '#888', fillOpacity: 0.35 }),
        onEachFeature: (f, l) => l.bindTooltip('Zona ' + f.properties.dari + '–' + f.properties.sampai + ' menit ke PKS ini', { sticky: true }),
      }).addTo(lapZona);
    }

    function gambarGaris() {
      lapGaris.clearLayers();
      (opsi.garis || []).forEach((g) => {
        const t = penanda[g.pks];
        if (!t || !g.asal) return;
        L.polyline([g.asal, t.getLatLng()], {
          color: STATUS[g.status] || WARNA.garis, weight: 3, opacity: 0.9, dashArray: g.jalan ? null : '6 6',
        }).bindTooltip(g.label, { sticky: true }).addTo(lapGaris);
        L.marker(g.asal, { icon: ikonAsal() }).bindPopup('Asal ' + g.label).addTo(lapGaris);
      });
      if (asal && dipilih && penanda[dipilih]) {
        L.polyline([asal, penanda[dipilih].getLatLng()], { color: WARNA.garis, weight: 3, dashArray: '8 6' })
          .bindTooltip('Garis lurus asal → PKS (bukan rute jalan)', { sticky: true }).addTo(lapGaris);
      }
    }

    function aturAsal(latlng) {
      asal = latlng;
      if (penandaAsal) map.removeLayer(penandaAsal);
      penandaAsal = asal ? L.marker(asal, { icon: ikonAsal(), zIndexOffset: 1000 }).bindPopup('<b>Lokasi RAM (GPS HP)</b>').addTo(map) : null;
      gambarGaris();
    }

    function pilih(id) {
      dipilih = id;
      Object.entries(penanda).forEach(([k, m]) => m.setStyle(gaya(k)));
      if (penanda[id]) penanda[id].bringToFront();
      gambarGaris();
      gambarZona(id);
    }

    aturAsal(asal);
    pilih(dipilih);
    [...sorot].forEach((id) => penanda[id] && penanda[id].bringToFront());

    if (opsi.klik) map.on('click', (e) => opsi.klik([e.latlng.lat, e.latlng.lng]));
    L.control.layers(null, overlay, { collapsed: true }).addTo(map);

    const titik = [];
    if (opsi.fokus === 'pilih' && dipilih && penanda[dipilih]) {
      titik.push(penanda[dipilih].getLatLng());
      if (asal) titik.push(asal);
    } else if (opsi.fokus === 'garis') {
      (opsi.garis || []).forEach((g) => { if (g.asal) titik.push(g.asal); if (penanda[g.pks]) titik.push(penanda[g.pks].getLatLng()); });
    } else if (opsi.fokus === 'asal' && asal) {
      titik.push(asal);
      sorot.forEach((id) => penanda[id] && titik.push(penanda[id].getLatLng()));
    }
    if (titik.length > 1) map.fitBounds(L.latLngBounds(titik).pad(0.3));
    else if (titik.length === 1) map.setView(titik[0], 13);
    else map.fitBounds(lapBatas.getBounds());

    return { map, pilih, aturAsal };
  }

  window.PetaTBS = { buat };
})();

/* Lokasi HP: Geolocation API (wajib HTTPS di server; localhost dikecualikan). Mode simulasi memakai titik klik peta. */
(function () {
  const LokasiHP = {
    simulasi: null, // [lat, lng] dari klik peta saat SIMULASI_LOKASI=true
    ambil() {
      if (LokasiHP.simulasi) {
        return Promise.resolve({ lat: LokasiHP.simulasi[0], lng: LokasiHP.simulasi[1], akurasi: 0, simulasi: true });
      }
      return new Promise((selesai, gagal) => {
        if (!navigator.geolocation) return gagal(new Error('Browser tidak mendukung lokasi.'));
        navigator.geolocation.getCurrentPosition(
          (pos) => selesai({ lat: pos.coords.latitude, lng: pos.coords.longitude, akurasi: pos.coords.accuracy }),
          (err) => gagal(new Error(err.code === 1 ? 'Izin lokasi ditolak. Izinkan akses lokasi di pengaturan browser.' : 'Lokasi HP tidak terbaca. Pastikan GPS aktif.')),
          { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 },
        );
      });
    },
  };
  window.LokasiHP = LokasiHP;
})();

/* Timer berjalan: <span data-timer="2026-11-04T10:00:00+07:00"></span> */
(function () {
  function pad(n) { return String(n).padStart(2, '0'); }
  function perbarui() {
    document.querySelectorAll('[data-timer]').forEach((el) => {
      const s = Math.max(0, Math.floor((Date.now() - new Date(el.dataset.timer).getTime()) / 1000));
      el.textContent = pad(Math.floor(s / 3600)) + ':' + pad(Math.floor(s / 60) % 60) + ':' + pad(s % 60);
    });
  }
  perbarui();
  setInterval(perbarui, 1000);
})();
