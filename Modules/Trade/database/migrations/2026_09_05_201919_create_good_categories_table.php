<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('good_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('sort_order')->default(1000);
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX good_categories_name_lower_unique ON good_categories (LOWER(name))');
    }

    public function down(): void
    {
        Schema::dropIfExists('good_categories');
    }
};
