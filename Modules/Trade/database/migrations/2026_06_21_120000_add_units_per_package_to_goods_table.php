<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bir korobkadagi (DevicePackage) standart dona soni — qurilma turi bo'yicha.
     * Masalan: 3-fazali MA309P/MA310U => 6. Korobkasiz turlarda null.
     */
    public function up(): void
    {
        Schema::table('goods', function (Blueprint $table) {
            $table->unsignedInteger('units_per_package')->nullable()->after('sort_order');
        });
    }

    public function down(): void
    {
        Schema::table('goods', function (Blueprint $table) {
            $table->dropColumn('units_per_package');
        });
    }
};
