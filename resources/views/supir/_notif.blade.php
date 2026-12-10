{{-- Banner + pengecekan tugas baru. Dipasang di semua halaman supir supaya notifikasi tetap masuk saat supir membuka detail tugas. --}}
<button type="button" class="tombol tombol-garis" id="tombol-notif" hidden>Aktifkan notifikasi</button>

<a href="#" class="notif" id="notif-baru" hidden>
    <span class="ikon" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
    </span>
    <span><b>Tugas baru dari admin RAM</b><br><span class="redup" id="notif-pesan"></span></span>
</a>

@push('skrip')
<script>
    // Notifikasi tugas baru, dua jalur:
    // 1. Web Push: HP didaftarkan ke layanan push browser; server mengirim notifikasi saat admin kirim tugas,
    //    jadi tetap masuk walau halaman/browser ditutup.
    // 2. Cadangan: selama halaman terbuka, cek server berkala (polling) lalu tampilkan banner + notifikasi.
    (function () {
        const urlCek = @json(route('supir.cek'));
        const selang = @json(config('tbs.selang_cek_detik')) * 1000;
        const kunci = 'tbs-notif-sw';
        const idSekarang = @json($idTugasDibuka ?? null);   // tugas yang sedang dibuka tidak perlu diberi tahu lagi
        const muatUlang = @json($muatUlangBilaBaru ?? false);
        const banner = document.getElementById('notif-baru');
        const tombol = document.getElementById('tombol-notif');
        const sw = 'serviceWorker' in navigator ? navigator.serviceWorker.register(@json(asset('sw.js'))).then(() => navigator.serviceWorker.ready).catch(() => null) : Promise.resolve(null);
        const kunciPublik = @json(config('tbs.vapid.public'));
        const urlPush = @json(route('supir.push'));
        let menungguAwal = null;

        function keBiner(b64) {
            const s = atob((b64 + '='.repeat((4 - b64.length % 4) % 4)).replace(/-/g, '+').replace(/_/g, '/'));
            return Uint8Array.from(s, (c) => c.charCodeAt(0));
        }

        // Daftarkan HP ini ke Web Push (diulang tiap halaman dibuka; server menyimpan sekali per HP)
        function langganan() {
            if (!kunciPublik || !('PushManager' in window) || !('Notification' in window) || Notification.permission !== 'granted') return;
            const opsi = { userVisibleOnly: true, applicationServerKey: keBiner(kunciPublik) };
            sw.then((reg) => reg && reg.pushManager.getSubscription()
                .then((ada) => ada || reg.pushManager.subscribe(opsi))
                .catch(() => reg.pushManager.getSubscription()                       // kunci server berganti: daftar ulang
                    .then((lama) => (lama ? lama.unsubscribe() : null))
                    .then(() => reg.pushManager.subscribe(opsi))))
                .then((sub) => sub && fetch(urlPush, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json', Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify(sub),
                }))
                .catch(() => {});
        }
        langganan();

        if ('Notification' in window && Notification.permission === 'default') {
            tombol.hidden = false;
            tombol.addEventListener('click', () => Notification.requestPermission().then((izin) => {
                tombol.hidden = true;
                if (izin !== 'granted') return;
                tampil('Notifikasi aktif', { body: 'Tugas baru dari admin RAM akan muncul di sini.', tag: 'tbs-uji' });
                langganan();
            }));
        }

        function tampil(judul, opsi) {
            if (!('Notification' in window) || Notification.permission !== 'granted') return;
            sw.then((reg) => {
                if (reg) return reg.showNotification(judul, opsi);
                new Notification(judul, opsi);   // browser laptop tanpa service worker
            }).catch(() => {});
        }

        function cek() {
            fetch(urlCek, { headers: { Accept: 'application/json' }, cache: 'no-store' })
                .then((r) => r.json())
                .then((d) => {
                    if (menungguAwal === null) menungguAwal = d.menunggu;
                    if (!d.terbaru || d.terbaru.id === idSekarang) { banner.hidden = true; return; }
                    banner.href = d.terbaru.url;
                    document.getElementById('notif-pesan').textContent = d.terbaru.pesan;
                    banner.hidden = false;
                    if (localStorage.getItem(kunci) === String(d.terbaru.id)) return;
                    localStorage.setItem(kunci, d.terbaru.id);
                    if (navigator.vibrate) navigator.vibrate([200, 100, 200]);
                    tampil('Tugas baru: kirim TBS', {
                        body: d.terbaru.pesan, tag: 'tugas-' + d.terbaru.id, data: { url: d.terbaru.url },
                        icon: @json(asset('ikon-192.png')), vibrate: [200, 100, 200], requireInteraction: true,
                    });
                    if (muatUlang && d.menunggu > menungguAwal) setTimeout(() => location.reload(), 4000);
                })
                .catch(() => {});
        }
        cek();
        setInterval(cek, selang);
        // HP sering menunda timer saat layar mati; cek langsung begitu halaman dibuka lagi
        document.addEventListener('visibilitychange', () => { if (!document.hidden) cek(); });
    })();
</script>
@endpush
