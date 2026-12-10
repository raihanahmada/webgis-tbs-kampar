<?php

namespace App\Services;

use App\Models\LanggananPush;
use App\Models\Pengiriman;
use App\Support\Format;
use Composer\CaBundle\CaBundle;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Web Push ke HP supir: notifikasi tetap masuk walau browser/halaman supir sedang ditutup.
 * Memakai layanan push bawaan browser (FCM untuk Chrome, Mozilla, Apple) dengan kunci VAPID milik aplikasi.
 */
class NotifikasiPush
{
    public static function aktif(): bool
    {
        return filled(config('tbs.vapid.public')) && filled(config('tbs.vapid.private'));
    }

    /** Beri tahu supir bahwa ada tugas baru. Gagal kirim tidak menggagalkan penyimpanan tugas. */
    public static function tugasBaru(Pengiriman $p): int
    {
        $p->loadMissing('pks');

        return self::kirim($p->supir_id, [
            'judul' => 'Tugas baru: kirim TBS',
            'pesan' => "{$p->plat}, ".Format::angka($p->tonase, 2)." ton ke {$p->pks->label}",
            'url' => route('supir.show', $p),
            'tag' => 'tugas-'.$p->id,
        ]);
    }

    /** @return int jumlah HP yang berhasil dikirimi */
    public static function kirim(int $userId, array $isi): int
    {
        if (! self::aktif()) {
            return 0;
        }

        $langganan = LanggananPush::where('user_id', $userId)->get();
        if ($langganan->isEmpty()) {
            return 0;
        }

        try {
            $push = new WebPush(['VAPID' => [
                'subject' => config('tbs.vapid.subject'),
                'publicKey' => config('tbs.vapid.public'),
                'privateKey' => config('tbs.vapid.private'),
            ]], ['TTL' => 3600, 'urgency' => 'high'], new Client([
                // pakai daftar CA bawaan composer/ca-bundle bila pengaturan curl.cainfo di php.ini tidak valid
                'verify' => CaBundle::getSystemCaRootBundlePath(),
                'timeout' => 10,
            ]));

            foreach ($langganan as $l) {
                $push->queueNotification(Subscription::create([
                    'endpoint' => $l->endpoint,
                    'keys' => ['p256dh' => $l->p256dh, 'auth' => $l->auth],
                ]), json_encode($isi));
            }

            $berhasil = 0;
            foreach ($push->flush() as $hasil) {
                if ($hasil->isSuccess()) {
                    $berhasil++;
                } elseif ($hasil->isSubscriptionExpired()) {
                    // HP mencabut izin atau browser dihapus: langganan dibuang
                    LanggananPush::where('endpoint_hash', hash('sha256', $hasil->getEndpoint()))->delete();
                } else {
                    Log::warning('Web Push gagal: '.$hasil->getReason());
                }
            }

            return $berhasil;
        } catch (\Throwable $e) {
            Log::warning('Web Push tidak terkirim: '.$e->getMessage());

            return 0;
        }
    }
}
