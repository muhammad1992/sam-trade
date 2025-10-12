<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Trade\Models\OrderPayment;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        //1. add customer_id column
        Schema::table('order_payments', function (Blueprint $table) {

            $table->unsignedBigInteger('customer_id')->nullable();

            //then add foreign key
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('set null');
        });

        //2. then fill customer_id with orders.customer_id
        OrderPayment::whereNull('customer_id')->get()->each(function ($payment) {
            if ($payment->order) {
                $payment->customer_id = $payment->order->customer_id;

                $payment->saveQuietly();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_payments', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn('customer_id');
        });
    }
};
