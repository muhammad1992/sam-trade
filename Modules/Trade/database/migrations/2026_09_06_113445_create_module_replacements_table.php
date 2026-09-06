<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Migratsiyani bajaradi. */
    public function up(): void
    {
        Schema::create('module_replacements', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('warehouse_id')->constrained('warehouses');
            $table->char('new_module', 1);
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /** Migratsiyani bekor qiladi. */
    public function down(): void
    {
        Schema::dropIfExists('module_replacements');
    }
};
