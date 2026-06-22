<?php

namespace Modules\Trade\Services;

use Illuminate\Support\Facades\DB;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use Modules\Trade\Actions\RecalculateDeviceStatuses;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceReturn;

class DeviceReturnService
{
    private const string EXPENSE_CATEGORY = 'Возврат товара';

    /**
     * Возврат hujjati birinchi marta saqlangach effektlarni qo'llash:
     *  1) qaytarilgan pulni kassadan расход (Expense) qilish,
     *  2) qurilmani eski sotuvning dona-bog'lanishidan uzish,
     *  3) statusni belgilash (годен -> В наличии, брак -> Брак).
     *
     * Qurilmalar avval hujjatga bog'langan bo'lishi kerak (devices()->sync(...)).
     */
    public function applyEffects(DeviceReturn $return): void
    {
        DB::transaction(function () use ($return): void {
            $this->lockDevices($return);
            $this->createExpense($return);
            $this->applyDeviceStatuses($return);
        });
    }

    /**
     * Hujjat tiklanganda (restored): расходни qayta yaratmaymiz, balki
     * o'chirilgan Expense'ni tiklab, qurilma statuslarini qayta qo'llaymiz.
     */
    public function restoreEffects(DeviceReturn $return): void
    {
        DB::transaction(function () use ($return): void {
            $this->lockDevices($return);

            if ($return->expense_id !== null) {
                Expense::withTrashed()->find($return->expense_id)?->restore();
            }

            $this->applyDeviceStatuses($return);
        });
    }

    /**
     * Hujjat o'chirilganda effektlarni bekor qilish:
     * расходни (Expense) o'chirish va qurilma statuslarini qayta hisoblash.
     * expense_id saqlanadi — tiklanganda aynan o'sha расход qayta tiklanadi.
     */
    public function revertEffects(DeviceReturn $return): void
    {
        DB::transaction(function () use ($return): void {
            if ($return->expense_id !== null) {
                // Model orqali o'chiramiz — ExpenseObserver kassa qoldig'ini qayta hisoblaydi.
                Expense::find($return->expense_id)?->delete();
            }

            $deviceIds = $this->deviceIds($return);
            if ($deviceIds !== []) {
                RecalculateDeviceStatuses::run($deviceIds);
            }
        });
    }

    private function createExpense(DeviceReturn $return): void
    {
        if ((float) $return->amount <= 0) {
            return;
        }

        // Idempotentlik: allaqachon aktiv расход bog'langan bo'lsa, qayta yaratmaymiz.
        if ($return->expense_id !== null && Expense::whereKey($return->expense_id)->exists()) {
            return;
        }

        $category = ExpenseCategory::firstOrCreate(['name' => self::EXPENSE_CATEGORY]);

        $expense = Expense::create([
            'date' => $return->date,
            'category_id' => $category->id,
            'cashbox_id' => $return->cashbox_id,
            'amount' => $return->amount,
            'currency_id' => $return->currency_id,
            'note' => $this->expenseNote($return),
        ]);

        $return->updateQuietly(['expense_id' => $expense->id]);
    }

    private function applyDeviceStatuses(DeviceReturn $return): void
    {
        $deviceIds = $this->deviceIds($return);
        if ($deviceIds === []) {
            return;
        }

        // Ikkala holatda ham qurilmani eski sotuvning dona-bog'lanishidan uzamiz
        // (zakaz summasi/mijoz hisobiga tegmaydi) — dona endi o'sha sotuvga tegishli emas.
        DB::table('order_item_devices')->whereIn('device_id', $deviceIds)->delete();

        if ($return->is_resellable) {
            // Годен: status приходга qarab qayta hisoblanadi — odatda "В наличии".
            RecalculateDeviceStatuses::run($deviceIds);

            return;
        }

        // Брак: yopishqoq status — RecalculateDeviceStatuses unga tegmaydi.
        Device::whereIn('id', $deviceIds)->update(['status' => DeviceStatusEnum::Defective]);
    }

    /**
     * Qurilma qatorlarini transaksiya oxirigacha qulflash — ikki parallel
     * возврат bitta qurilmani bir vaqtda qayta ishlay olmaydi.
     */
    private function lockDevices(DeviceReturn $return): void
    {
        $deviceIds = $this->deviceIds($return);
        if ($deviceIds !== []) {
            Device::whereIn('id', $deviceIds)->lockForUpdate()->get();
        }
    }

    /**
     * @return list<int>
     */
    private function deviceIds(DeviceReturn $return): array
    {
        return $return->devices()->pluck('devices.id')->all();
    }

    private function expenseNote(DeviceReturn $return): string
    {
        $note = "Возврат №{$return->id} — {$return->returner_name}";

        return $return->note !== null && $return->note !== ''
            ? "{$note}. {$return->note}"
            : $note;
    }
}
