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
        // Repair moduli o'chirilgan bo'lsa repair_payments jadvali bo'lmaydi — o'tkazib yuboramiz.
        if (! Schema::hasTable('repair_payments') || Schema::hasColumn('repair_payments', 'deleted_at')) {
            return;
        }

        Schema::table('repair_payments', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('repair_payments')) {
            return;
        }

        Schema::table('repair_payments', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
