/* Peta Leaflet WebGIS TBS Kampar: batas kecamatan, zona waktu, PKS, RAM mitra, dan rute. */
(function () {
  const WARNA = { pks: '#7C8A82', sorot: '#1F5135', pilih: '#2F6FB3', ram: '#E07A1F', rute: '#2F6FB3' };
  const cache = {};

  function muat(nama) {
    if (!cache[nama]) cache[nama] = fetch('/data/' + nama).then((r) => r.json());
    return cache[nama];
  }

  function judul(teks) {
    return teks.toLowerCase().replace(/\b\w/g, (h) => h.toUpperCase());
  }

  /**
   * opsi: { zona: bool, sorot: [id_pks], pilih: id_pks|null, rute: [id_pks], fokus: 'ram'|'kampar'|'pilih' }
   * Mengembalikan objek dengan fungsi pilih(id_pks) untuk menyorot PKS dan rutenya.
   */
  async function buat(elId, opsi = {}) {
    const map = L.map(elId, { zoomControl: true });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 18,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    const [batas, zona, pks, ram, rute] = await Promise.all([
      muat('batas_kecamatan_kampar.geojson'), muat('zona_waktu_ram.geojson'), muat('pks_kampar.geojson'),
      muat('ram_mitra.geojson'), muat('rute_ram_pks.geojson'),
    ]);

    const lapBatas = L.geoJSON(batas, {
      style: { color: '#55605A', weight: 1, fill: false, dashArray: '4 3' },
      onEachFeature: (f, l) => l.bindTooltip('Kec. ' + f.properties.kecamatan, { sticky: true }),
    }).addTo(map);

    const overlay = { 'Batas kecamatan': lapBatas };
    if (opsi.zona) {
      const lapZona = L.geoJSON(zona, {
        style: (f) => ({ color: '#1F5135', weight: 0.5, fillColor: '#1F5135', fillOpacity: 0.20 - f.properties.menit_atas / 1600 }),
        onEachFeature: (f, l) => l.bindTooltip('Zona ' + f.properties.menit_bawah + '–' + f.properties.menit_atas + ' menit', { sticky: true }),
      }).addTo(map);
      lapZona.bringToBack();
      overlay['Zona waktu tempuh'] = lapZona;
    }

    const lapRute = L.layerGroup().addTo(map);
    const penanda = {};
    const sorot = new Set(opsi.sorot || []);
    let dipilih = opsi.pilih || null;

    function gaya(id) {
      if (id === dipilih) return { radius: 9, color: '#fff', weight: 2, fillColor: WARNA.pilih, fillOpacity: 1 };
      if (sorot.has(id)) return { radius: 8, color: '#fff', weight: 2, fillColor: WARNA.sorot, fillOpacity: 1 };
      return { radius: 5, color: '#fff', weight: 1, fillColor: WARNA.pks, fillOpacity: 0.9 };
    }

    const lapPks = L.layerGroup().addTo(map);
    pks.features.forEach((f) => {
      const p = f.properties;
      const [lng, lat] = f.geometry.coordinates;
      penanda[p.id_pks] = L.circleMarker([lat, lng], gaya(p.id_pks))
        .bindPopup('<b>' + judul(p.nama) + '</b><br>Kec. ' + p.kecamatan + (p.kapasitas ? '<br>' + p.kapasitas + ' ton/jam' : ''))
        .addTo(lapPks);
    });
    overlay['PKS'] = lapPks;

    const [rLng, rLat] = ram.features[0].geometry.coordinates;
    const ikonRam = L.divIcon({ className: '', html: '<div class="penanda-ram"></div>', iconSize: [18, 18], iconAnchor: [9, 9] });
    L.marker([rLat, rLng], { icon: ikonRam, zIndexOffset: 1000 }).bindPopup('<b>' + ram.features[0].properties.nama + '</b>').addTo(map);

    function gambarRute(ids) {
      lapRute.clearLayers();
      rute.features.filter((f) => ids.includes(f.properties.id_pks)).forEach((f) => {
        L.geoJSON(f, { style: { color: WARNA.rute, weight: 4, opacity: 0.85 } }).addTo(lapRute);
      });
    }

    function pilih(id) {
      dipilih = id;
      Object.entries(penanda).forEach(([k, m]) => m.setStyle(gaya(k)));
      if (penanda[id]) penanda[id].bringToFront();
      gambarRute(id ? [id] : (opsi.rute || []));
    }

    gambarRute(dipilih ? [dipilih] : (opsi.rute || []));
    [...sorot, dipilih].forEach((id) => penanda[id] && penanda[id].bringToFront());

    L.control.layers(null, overlay, { collapsed: true }).addTo(map);

    if (opsi.fokus === 'pilih' && dipilih && penanda[dipilih]) {
      map.fitBounds(L.latLngBounds([[rLat, rLng], penanda[dipilih].getLatLng()]).pad(0.35));
    } else if (opsi.fokus === 'ram') {
      map.setView([rLat, rLng], 10);
    } else {
      map.fitBounds(lapBatas.getBounds());
    }

    return { map, pilih };
  }

  window.PetaTBS = { buat };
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
