<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pks', function (Blueprint $table) {
            $table->string('id_pks', 20)->primary();        // ID Universal Mill List
            $table->string('nama');
            $table->string('perusahaan')->nullable();
            $table->string('kecamatan', 60);
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->unsignedSmallInteger('kapasitas')->nullable(); // ton/jam
            $table->decimal('waktu_menit', 6, 1)->nullable();     // waktu tempuh dari RAM mitra (ArcMap)
            $table->decimal('jarak_km', 7, 2)->nullable();        // jarak rute dari RAM mitra (ArcMap)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pks');
    }
};
