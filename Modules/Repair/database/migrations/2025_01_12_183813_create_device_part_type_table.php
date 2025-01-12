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
        Schema::create('device_part_type', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('part_id');
            $table->unsignedBigInteger('type_id');

            $table->foreign('part_id')->references('id')->on('device_parts');
            $table->foreign('type_id')->references('id')->on('device_types');

            $table->unique(['part_id', 'type_id']);

            $table->timestamps();
        });

        //fill from device_parts
        $parts = DB::table('device_parts')->get();
        foreach ($parts as $part) {
            DB::table('device_part_type')->insert([
                'part_id' => $part->id,
                'type_id' => $part->type_id,
            ]);
        }

        Schema::dropColumns('device_parts', ['type_id']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_part_type');
    }
};
