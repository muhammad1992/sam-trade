<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Region;
use App\Models\Province;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->foreignIdFor(Province::class)->nullable()->after('status');
            $table->foreignIdFor(Region::class)->nullable()->after('province_id');
        });
    }

    public function down(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropForeign(['province_id']);
            $table->dropForeign(['region_id']);
            $table->dropColumn(['province_id', 'region_id']);
        });
    }
}; 