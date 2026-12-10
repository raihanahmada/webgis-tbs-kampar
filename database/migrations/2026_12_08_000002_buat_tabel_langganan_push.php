<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Langganan Web Push per HP supir (satu supir bisa punya beberapa HP/browser). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('langganan_push', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique();   // endpoint bisa >500 karakter, jadi unik lewat hash
            $table->string('p256dh');
            $table->string('auth');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('langganan_push');
    }
};
