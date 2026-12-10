<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('tbs:vapid', function () {
    // Di Windows, PHP butuh OPENSSL_CONF (mis. <folder php>\extras\ssl\openssl.cnf) untuk membuat kunci EC
    $k = \Minishlink\WebPush\VAPID::createVapidKeys();
    $this->line('Salin ke .env:');
    $this->line('VAPID_PUBLIC_KEY='.$k['publicKey']);
    $this->line('VAPID_PRIVATE_KEY='.$k['privateKey']);
})->purpose('Buat pasangan kunci VAPID untuk Web Push');
