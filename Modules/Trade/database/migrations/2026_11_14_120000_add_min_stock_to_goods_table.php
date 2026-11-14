<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tovarning minimal qoldig'i: skladdagi qoldiq shu songa teng yoki undan kam
     * bo'lsa, «Остаток» sahifasida «Заканчивается» deb belgilanadi. Bo'sh — nazorat yo'q.
     */
    public function up(): void
    {
        Schema::table('goods', function (Blueprint $table) {
            $table->unsignedInteger('min_stock')->nullable()->after('units_per_package');
        });
    }

    public function down(): void
    {
        Schema::table('goods', function (Blueprint $table) {
            $table->dropColumn('min_stock');
        });
    }
};
