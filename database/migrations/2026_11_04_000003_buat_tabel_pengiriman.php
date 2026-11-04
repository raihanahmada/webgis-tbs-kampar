<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengiriman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users');
            $table->foreignId('supir_id')->constrained('users');
            $table->string('pks_id', 20);
            $table->foreign('pks_id')->references('id_pks')->on('pks');
            $table->string('plat', 20);
            $table->decimal('tonase', 6, 2);
            $table->dateTime('waktu_panen');                      // panen tertua dalam muatan
            $table->decimal('estimasi_menit', 6, 1);              // waktu tempuh model saat dikirim
            $table->string('status', 20)->default('menunggu')->index(); // menunggu | berangkat | tiba
            $table->dateTime('dikirim_at');
            $table->dateTime('berangkat_at')->nullable();
            $table->dateTime('tiba_at')->nullable();
            $table->decimal('berangkat_lat', 10, 7)->nullable();
            $table->decimal('berangkat_lng', 10, 7)->nullable();
            $table->decimal('tiba_lat', 10, 7)->nullable();
            $table->decimal('tiba_lng', 10, 7)->nullable();
            $table->decimal('jarak_tiba_km', 6, 2)->nullable();   // jarak posisi HP ke PKS saat Tiba
            $table->decimal('umur_jam', 6, 2)->nullable();        // umur TBS saat tiba
            $table->decimal('alb', 6, 3)->nullable();             // perkiraan kenaikan ALB (%)
            $table->string('status_mutu', 10)->nullable();        // Hijau | Kuning | Merah
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengiriman');
    }
};
