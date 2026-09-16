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
        Schema::create('mobile_save_request_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('operation', 16);
            $table->uuid('request_key')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->longText('raw_body');
            $table->string('raw_body_encoding', 8)->default('utf-8');
            $table->text('content_type')->nullable();
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->longText('response_body')->nullable();
            $table->text('exception_class')->nullable();
            $table->text('exception_message')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['operation', 'request_key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mobile_save_request_attempts');
    }
};
