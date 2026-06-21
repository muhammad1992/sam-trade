<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Repair moduli o'chirilgan bo'lsa repairs jadvali bo'lmaydi — o'tkazib yuboramiz.
        if (! Schema::hasTable('repairs') || Schema::hasColumn('repairs', 'certificate_url')) {
            return;
        }

        Schema::table('repairs', function (Blueprint $table) {
            $table->string('certificate_url', 200)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('repairs')) {
            return;
        }

        Schema::table('repairs', function (Blueprint $table) {
            $table->dropColumn('certificate_url');
        });
    }
};
