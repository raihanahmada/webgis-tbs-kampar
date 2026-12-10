<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jam muatan selesai dibongkar di PKS (dikonfirmasi supir), beserta umur TBS, ALB, dan status mutu
 * yang dihitung ulang sampai jam bongkar dengan rumus yang sama seperti saat tiba.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengiriman', function (Blueprint $table) {
            $table->dateTime('bongkar_at')->nullable()->after('tiba_at');
            $table->decimal('umur_bongkar_jam', 6, 2)->nullable()->after('status_mutu');   // umur TBS saat bongkar
            $table->decimal('alb_bongkar', 6, 3)->nullable()->after('umur_bongkar_jam');   // perkiraan ALB saat bongkar (%)
            $table->string('status_mutu_bongkar', 10)->nullable()->after('alb_bongkar');   // Hijau | Kuning | Merah
        });
    }

    public function down(): void
    {
        Schema::table('pengiriman', function (Blueprint $table) {
            $table->dropColumn(['bongkar_at', 'umur_bongkar_jam', 'alb_bongkar', 'status_mutu_bongkar']);
        });
    }
};
