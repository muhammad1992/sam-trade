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
            $table->foreignIdFor(Contract::class)->constrained('contracts')->nullable();
            $table->foreignIdFor(Province::class)->constrained('provinces');
            $table->foreignIdFor(Region::class)->constrained('regions');
            $table->date('receipt_date')->nullable();
            $table->text('defect');
            $table->foreignIdFor(Device::class)->constrained('devices');
            $table->text('result')->nullable();
            $table->string('counter_from')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->date('verification_date')->nullable();
            $table->string('seal_number')->nullable(); //№ пломбы
            $table->integer('gost_payment')->nullable();
            $table->text('comment')->nullable();
            $table->boolean('submitted')->default(false);
            $table->date('submitted_date')->nullable();

            //currency_rate
            $table->integer('currency_rate')->nullable();

            //fk
            $table->foreignIdFor(User::class, 'repaired_by')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repairs');
    }
};
