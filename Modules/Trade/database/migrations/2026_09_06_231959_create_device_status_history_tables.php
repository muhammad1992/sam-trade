<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->string('device_cancellation_key', 100)->nullable();
        });
        foreach (['orders', 'order_items', 'device_returns'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->string('device_cancellation_key', 100)->nullable();
                if ($name !== 'order_items') {
                    $table->json('deleted_relationships')->nullable();
                }
            });
        }
        Schema::create('device_status_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->string('operation_type', 40);
            $table->string('source_type');
            $table->unsignedBigInteger('source_id');
            $table->string('operation_key', 100);
            $table->foreignId('previous_operation_id')->nullable()->constrained('device_status_operations')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('before_state');
            $table->json('after_state');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
            $table->unique(['device_id', 'source_type', 'source_id', 'operation_key'], 'device_operation_identity_unique');
            $table->index(['source_type', 'source_id'], 'device_operation_source_index');
            $table->index(['device_id', 'cancelled_at']);
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->integer('status')->default(0)->change();
            $table->foreignId('current_status_operation_id')->nullable()->constrained('device_status_operations')->restrictOnDelete();
            $table->foreignId('active_order_id')->nullable()->constrained('orders')->restrictOnDelete();
        });

        Schema::create('stock_confirmations', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_key')->unique();
            $table->string('payload_hash', 64);
            $table->foreignId('device_package_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('confirmed_at');
            $table->text('note')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason')->nullable();
            $table->json('result')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_confirmation_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_confirmation_id')->constrained()->restrictOnDelete();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->foreignId('device_status_operation_id')->constrained()->restrictOnDelete();
            $table->json('snapshot');
            $table->timestamps();
            $table->unique(['stock_confirmation_id', 'device_id'], 'stock_confirmation_device_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('device_status_operations')->exists()
            || DB::table('stock_confirmations')->exists()) {
            throw new RuntimeException('Device history exists. Restore a compatible application version without dropping its history.');
        }
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn('device_cancellation_key');
        });
        foreach (['orders', 'order_items', 'device_returns'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->dropColumn('device_cancellation_key');
                if ($name !== 'order_items') {
                    $table->dropColumn('deleted_relationships');
                }
            });
        }
        Schema::dropIfExists('stock_confirmation_devices');
        Schema::dropIfExists('stock_confirmations');
        Schema::table('devices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_status_operation_id');
            $table->dropConstrainedForeignId('active_order_id');
        });
        Schema::dropIfExists('device_status_operations');
    }
};
