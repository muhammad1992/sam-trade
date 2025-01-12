<?php

use App\Models\Province;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\Device;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('repairs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->nullable()->constrained('contracts');
            $table->foreignId('province_id')->nullable()->constrained('provinces');
            $table->foreignId('region_id')->nullable()->constrained('regions');
            $table->date('receipt_date')->nullable();

            $table->text('defect');
            $table->foreignId('device_id')->nullable()->constrained('devices');
            $table->string('counter_from')->nullable();

            $table->text('result')->nullable();
            $table->tinyInteger('status')->nullable()->default(null);

            $table->string('seal_number')->nullable(); //№ пломбы
            $table->integer('gost_payment')->nullable();
            $table->text('comment')->nullable();

            //currency_rate
            $table->integer('currency_rate')->nullable();

            //repaired_at
            $table->timestamp('repaired_at')->nullable();
            //repaired_by
            $table->foreignId('repaired_by')->nullable()->constrained('users');

            //certified_at
            $table->timestamp('certified_at')->nullable();
            //certified_by
            $table->foreignId('certified_by')->nullable()->constrained('users');

            //issued_at
            $table->timestamp('issued_at')->nullable();
            //issued_by
            $table->foreignId('issued_by')->nullable()->constrained('users');

            $table->timestamps();
            //created_by
            $table->foreignId('created_by')->nullable()->constrained('users');
            //updated_by
            $table->foreignId('updated_by')->nullable()->constrained('users');

            $table->softDeletes();
            //deleted_by
            $table->foreignId('deleted_by')->nullable()->constrained('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repairs');
    }
};
