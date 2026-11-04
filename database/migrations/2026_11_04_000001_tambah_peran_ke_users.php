<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('supir')->after('email'); // admin_ram | supir
            $table->string('plat', 20)->nullable()->after('role');        // plat truk tetap milik supir
            $table->string('no_hp', 20)->nullable()->after('plat');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'plat', 'no_hp']);
        });
    }
};
