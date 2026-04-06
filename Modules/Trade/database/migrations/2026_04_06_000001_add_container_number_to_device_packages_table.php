<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('device_packages', function (Blueprint $table) {
            $table->string('container_number')->nullable()->after('barcode');
        });
    }

    public function down(): void
    {
        Schema::table('device_packages', function (Blueprint $table) {
            $table->dropColumn('container_number');
        });
    }
};
