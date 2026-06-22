<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * DeviceStatusEnum qayta raqamlandi (Reserved=2 qo'shildi):
     *   0 Pending, 1 InStock, 2 Reserved(YANGI), 3 Sold, 4 Defective, 5 Returned.
     * Mavjud devices.status qiymatlarini yangi raqamlarga moslaymiz.
     * Yuqoridan pastga (4→5, 3→4, 2→3) — qiymatlar bir-biriga to'qnashmasligi uchun.
     */
    public function up(): void
    {
        DB::table('devices')->where('status', 4)->update(['status' => 5]); // Returned
        DB::table('devices')->where('status', 3)->update(['status' => 4]); // Defective
        DB::table('devices')->where('status', 2)->update(['status' => 3]); // Sold
    }

    public function down(): void
    {
        // Reserved(2) eski sxemada mavjud emas (eski 2 = Sold). Rollback paytida
        // band qurilmalar fizik jihatdan skladda turgani uchun avval InStock(1) ga
        // normallashtiramiz — keyin pastdan yuqoriga teskari moslash bo'sh 2 ga tushadi.
        DB::table('devices')->where('status', 2)->update(['status' => 1]); // Reserved -> InStock
        DB::table('devices')->where('status', 3)->update(['status' => 2]); // Sold
        DB::table('devices')->where('status', 4)->update(['status' => 3]); // Defective
        DB::table('devices')->where('status', 5)->update(['status' => 4]); // Returned
    }
};
