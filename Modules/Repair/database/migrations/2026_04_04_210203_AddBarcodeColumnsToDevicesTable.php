<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Inventory\Enums\DeviceStatusEnum;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            //device_package_id
            $table->unsignedBigInteger('device_package_id');

            //barcode
            $table->string('barcode')->unique();

            //status
            $table->integer('status')->default(DeviceStatusEnum::InStock->value);

            //model_id FK: device_models -> goods
            $table->dropForeign(['model_id']);
            $table->foreign('model_id')->references('id')->on('goods');

            //fk
            $table->foreign('device_package_id')->references('id')->on('device_packages')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropForeign(['device_package_id']);
            $table->dropForeign(['model_id']);
            $table->foreign('model_id')->references('id')->on('device_models');
            $table->dropColumn(['device_package_id', 'barcode', 'status']);
        });
    }
};
