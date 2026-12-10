// Service worker WebGIS TBS: hanya untuk menampilkan notifikasi tugas baru di HP supir.
// Android Chrome tidak mengizinkan `new Notification()` dari halaman; notifikasi harus lewat service worker.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));

// Web Push dari server (masuk walau halaman/browser supir sedang ditutup)
self.addEventListener('push', (e) => {
  let d = {};
  try { d = e.data ? e.data.json() : {}; } catch (_) { d = { pesan: e.data ? e.data.text() : '' }; }
  e.waitUntil(self.registration.showNotification(d.judul || 'Tugas baru dari admin RAM', {
    body: d.pesan || '',
    tag: d.tag || 'tugas-baru',
    data: { url: d.url || '/supir' },
    icon: '/ikon-192.png',
    badge: '/ikon-192.png',
    vibrate: [200, 100, 200],
    requireInteraction: true,
  }));
});

// Notifikasi diketuk: buka halaman tugas (pakai tab yang sudah terbuka bila ada)
self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  const url = (e.notification.data && e.notification.data.url) || '/supir';
  e.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((tab) => {
      const ada = tab.find((t) => 'focus' in t);
      if (ada) return ada.focus().then((t) => (t.navigate ? t.navigate(url) : t));
      return self.clients.openWindow(url);
    })
  );
});
