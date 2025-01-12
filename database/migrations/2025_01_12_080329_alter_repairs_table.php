<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Repair\Models\Contract;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('repairs', function (Blueprint $table) {
            //created_by
            $table->foreignId('created_by')->nullable()->constrained('users');

            //verification_date -> repaired_at
            $table->renameColumn('verification_date', 'repaired_at');

            //certified_at
            $table->timestamp('certified_at')->nullable();
            //certified_by
            $table->foreignId('certified_by')->nullable()->constrained('users');

            //submitted_at
            $table->timestamp('issued_at')->nullable();

            //submitted_by
            $table->foreignId('issued_by')->nullable()->constrained('users');

            //updated_by
            $table->foreignId('updated_by')->nullable()->constrained('users');

            //deleted_by
            $table->foreignId('deleted_by')->nullable()->constrained('users');

            //drop submitted
            $table->dropColumn('submitted');
            //drop submitted_date
            $table->dropColumn('submitted_date');

            //status
            $table->integer('status')->nullable()->default(null)->change();

//            //fk contract_id
            $table->foreign('contract_id')->references('id')->on('contracts')->cascadeOnDelete();

//            //fk repaired_by
            $table->foreign('repaired_by')->references('id')->on('users')->cascadeOnDelete();
        });


        Schema::table('repairs', function (Blueprint $table) {
            $table->timestamp('repaired_at')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('repairs', function (Blueprint $table) {
            $table->renameColumn('repaired_at', 'verification_date');
            $table->dropColumn('certified_at');
            $table->dropColumn('certified_by');
            $table->dropColumn('issued_at');
            $table->dropColumn('issued_by');
            $table->dropColumn('updated_by');
            $table->dropColumn('deleted_by');
            $table->dropForeign(['created_by']);
            $table->dropColumn('created_by');

            //submitted
            $table->boolean('submitted')->default(false);
            //submitted_date
            $table->date('submitted_date')->nullable();
        });

        Schema::table('repairs', function (Blueprint $table) {
            $table->date('verification_date')->nullable()->change();
        });
    }
};
