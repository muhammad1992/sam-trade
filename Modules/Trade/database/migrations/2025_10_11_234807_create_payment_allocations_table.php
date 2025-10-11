<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();

            // Asosiy bog'lanishlar
            $table->foreignId('payment_id')
                ->references('id')
                ->on('order_payments')
                ->cascadeOnDelete();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();

            $table->foreignId('customer_id')
                ->constrained()
                ->cascadeOnDelete();

            // Summa va valyuta
            $table->decimal('amount', 15, 2)->comment('Allocated amount in payment currency');
            $table->foreignId('currency_id')->constrained()->comment('Payment currency');
            $table->decimal('amount_in_order_currency', 15, 2)->nullable()->comment('Converted amount in order currency');
            $table->decimal('exchange_rate', 15, 6)->nullable()->comment('Exchange rate used for conversion');

            // Meta ma'lumotlar
            $table->date('allocation_date');
            $table->text('notes')->nullable();
            $table->string('allocation_type', 50)->default('payment')->comment('payment|adjustment|opening|refund');

            // Audit
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            // Indexes for performance
            $table->index(['customer_id', 'allocation_date']);
            $table->index(['order_id', 'payment_id']);
            $table->index('allocation_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');
    }
};
