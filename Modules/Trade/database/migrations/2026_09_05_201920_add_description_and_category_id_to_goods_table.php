<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goods', function (Blueprint $table) {
            $table->text('description')->nullable();
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('good_categories')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('goods', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn('description');
        });
    }
};
