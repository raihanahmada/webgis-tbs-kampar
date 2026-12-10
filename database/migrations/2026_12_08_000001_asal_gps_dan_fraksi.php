<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Titik RAM tidak lagi tetap: diambil dari GPS HP admin RAM saat input pengiriman,
 * dan waktu tempuh dibaca dari zona service area 46 PKS (hasil ArcMap).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengiriman', function (Blueprint $table) {
            $table->unsignedTinyInteger('fraksi')->default(2)->after('waktu_panen');          // fraksi kematangan panen 1–3
            $table->decimal('asal_lat', 10, 7)->nullable()->after('fraksi');                  // GPS HP admin RAM saat input
            $table->decimal('asal_lng', 10, 7)->nullable()->after('asal_lat');
            $table->unsignedSmallInteger('asal_akurasi_m')->nullable()->after('asal_lng');
            $table->decimal('estimasi_dari_menit', 6, 1)->nullable()->after('estimasi_menit'); // batas bawah zona
        });

        // waktu tempuh kini bergantung pada lokasi asal, bukan nilai tetap per PKS
        Schema::table('pks', function (Blueprint $table) {
            $table->dropColumn(['waktu_menit', 'jarak_km']);
        });
    }

    public function down(): void
    {
        Schema::table('pks', function (Blueprint $table) {
            $table->decimal('waktu_menit', 6, 1)->nullable();
            $table->decimal('jarak_km', 7, 2)->nullable();
        });

        Schema::table('pengiriman', function (Blueprint $table) {
            $table->dropColumn(['fraksi', 'asal_lat', 'asal_lng', 'asal_akurasi_m', 'estimasi_dari_menit']);
        });
    }
};
