<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\ExpenseCategory;
use Modules\Repair\Models\Cashbox;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignIdFor(ExpenseCategory::class, 'category_id')->nullable();
            $table->foreignIdFor(Cashbox::class);
            $table->decimal('amount');
            $table->foreignIdFor(Currency::class);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
