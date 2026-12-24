<?php

namespace Modules\Inventory\Actions;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Trade\Models\DeviceReturn;

class CalculateWarehouseBalanceFromDate
{
    use AsAction;

    public function handle(string|Carbon $from_date = '0001-01-01'): void
    {
        if ($from_date instanceof Carbon) {
            $from_date = $from_date->format('Y-m-d');
        }

        WarehouseBalance::query()
            ->where('date', '>=', $from_date)
            ->delete();

        // Quyidagi hisob PostgreSQL WITH va WINDOW FUNCTION orqali bajariladi.

        // Boshlanish sanasidan oldingi oxirgi qoldiq olinadi.

        // Приход miqdori qo'shiladi.

        // Chiqim miqdori ayiriladi.

        // Ta'mirda ishlatilgan ehtiyot qismlar ayiriladi.

        // Skladga kirgan ko'chirishlar qo'shiladi.

        // Skladdan chiqqan ko'chirishlar ayiriladi.

        // Sotilgan va mijozdan yaroqli holda qaytgan qurilmalar o'zi sotilgan skladga qo'shiladi.

        // Hisoblangan qoldiqlar warehouse_balances jadvaliga yoziladi.

        $query = '
        WITH previous_balance AS (
            SELECT
                warehouse_id,
                item_id,
                COALESCE(amount, 0) AS balance
            FROM (
                     SELECT
                         warehouse_id,
                         item_id,
                         amount,
                         ROW_NUMBER() OVER (
                             PARTITION BY warehouse_id, item_id
                             ORDER BY date DESC
                             ) AS rn
                     FROM warehouse_balances
                     WHERE date < CAST(:from_date AS DATE)
                 ) AS ranked_balances
            WHERE rn = 1
        ),
             returned_devices AS (
                SELECT dr.date, oi.warehouse_id, oi.item_id, COUNT(DISTINCT dso.id) AS amount
                FROM device_status_operations dso
                INNER JOIN device_returns dr ON dr.id = dso.source_id AND dr.deleted_at IS NULL
                INNER JOIN order_item_devices oid ON oid.device_id = dso.device_id
                INNER JOIN order_items oi ON oi.id = oid.order_item_id AND oi.deleted_at IS NULL
                INNER JOIN orders o ON o.id = oi.order_id AND o.status = 3 AND o.deleted_at IS NULL
                WHERE dso.source_type = :return_type
                  AND dso.operation_type = \'return\'
                  AND dso.cancelled_at IS NULL
                  AND (dso.before_state->>\'status\')::INT = 3
                  AND (dso.before_state->>\'active_order_id\')::BIGINT = o.id
                  AND (dso.after_state->>\'status\')::INT = 1
                GROUP BY dr.date, oi.warehouse_id, oi.item_id
             ),
             combinations AS (
                SELECT DISTINCT date, warehouse_id, item_id FROM (

                     SELECT date, warehouse_id, item_id
                     FROM receipts
                     WHERE date >= :from_date AND deleted_at IS NULL

                     UNION
                     SELECT date, warehouse_id, item_id
                     FROM outflow
                     WHERE date >= :from_date AND deleted_at IS NULL

                     UNION
                     SELECT r.repaired_at::DATE as date, rup.warehouse_id, rup.part_id as item_id
                     FROM repair_used_parts rup
                     inner join repairs r on rup.repair_id = r.id
                     WHERE r.repaired_at::DATE >= :from_date AND rup.deleted_at IS NULL AND r.deleted_at IS NULL

                     UNION
                     SELECT date, to_warehouse_id as warehouse_id, item_id
                     FROM warehouse_transfers
                     WHERE date >= :from_date AND deleted_at IS NULL

                     UNION
                     SELECT date, from_warehouse_id as warehouse_id, item_id
                     FROM warehouse_transfers
                     WHERE date >= :from_date AND deleted_at IS NULL


                     UNION
                     SELECT o.date, oi.warehouse_id, oi.item_id
                     FROM order_items oi
                     INNER JOIN orders o ON oi.order_id = o.id
                     WHERE o.date >= :from_date AND o.status = 3 AND o.deleted_at IS NULL AND oi.deleted_at IS NULL

                     UNION
                     SELECT mr.date, mr.warehouse_id, mrd.from_model_id AS item_id
                     FROM module_replacement_devices mrd
                     INNER JOIN module_replacements mr ON mrd.module_replacement_id = mr.id
                     WHERE mr.date >= :from_date AND mr.deleted_at IS NULL

                     UNION
                     SELECT mr.date, mr.warehouse_id, mrd.to_model_id AS item_id
                     FROM module_replacement_devices mrd
                     INNER JOIN module_replacements mr ON mrd.module_replacement_id = mr.id
                     WHERE mr.date >= :from_date AND mr.deleted_at IS NULL

                     UNION
                     SELECT date, warehouse_id, item_id
                     FROM returned_devices
                     WHERE date >= :from_date
                ) dates
             ),
             transactions AS (
                SELECT d.date::date AS date,
                       d.warehouse_id,
                       d.item_id,
                       COALESCE(r.amount, 0) AS receipt,
                       COALESCE(o.amount, 0) AS outflow,
                       COALESCE(rp.amount, 0) AS repair_used,
                       COALESCE(wt_in.amount, 0) AS transfer_in,
                       COALESCE(wt_out.amount, 0) AS transfer_out,
                       COALESCE(oi.amount, 0) AS order_items_amount,
                       COALESCE(mr_out.amount, 0) AS replacement_out,
                       COALESCE(mr_in.amount, 0) AS replacement_in,
                       COALESCE(rd.amount, 0) AS returned
                FROM combinations d

                LEFT JOIN (
                    SELECT date, warehouse_id, item_id, SUM(amount) AS amount
                    FROM receipts
                    WHERE deleted_at IS NULL
                    GROUP BY date, warehouse_id, item_id
                ) r ON d.date = r.date AND d.item_id = r.item_id AND r.warehouse_id = d.warehouse_id

                LEFT JOIN (
                    SELECT date, warehouse_id, item_id, SUM(amount) AS amount
                    FROM outflow
                    WHERE deleted_at IS NULL
                    GROUP BY date, warehouse_id, item_id
                ) o ON d.date = o.date AND d.item_id = o.item_id AND o.warehouse_id = d.warehouse_id

                LEFT JOIN (
                    SELECT r.repaired_at::DATE as date, rup.warehouse_id, rup.part_id as item_id, SUM(rup.amount) AS amount
                    FROM repair_used_parts rup
                    inner join repairs r on rup.repair_id = r.id
                    WHERE rup.deleted_at IS NULL AND r.deleted_at IS NULL
                    GROUP BY r.repaired_at::DATE, rup.warehouse_id, rup.part_id
                ) rp ON d.date = rp.date AND d.item_id = rp.item_id AND rp.warehouse_id = d.warehouse_id

                LEFT JOIN (
                    SELECT date, to_warehouse_id as warehouse_id, item_id, SUM(amount) AS amount
                    FROM warehouse_transfers
                    WHERE deleted_at IS NULL
                    GROUP BY date, to_warehouse_id, item_id
                ) wt_in ON d.date = wt_in.date AND d.item_id = wt_in.item_id AND wt_in.warehouse_id = d.warehouse_id
                         LEFT JOIN (
                    SELECT date, from_warehouse_id as warehouse_id, item_id, SUM(amount) AS amount
                    FROM warehouse_transfers
                    WHERE deleted_at IS NULL
                    GROUP BY date, from_warehouse_id, item_id
                ) wt_out ON d.date = wt_out.date AND d.item_id = wt_out.item_id AND wt_out.warehouse_id = d.warehouse_id


                LEFT JOIN (
                    SELECT o.date, oi.warehouse_id, oi.item_id, SUM(oi.amount) AS amount
                    FROM order_items oi
                    INNER JOIN orders o ON oi.order_id = o.id
                    WHERE o.status = 3 AND o.deleted_at IS NULL AND oi.deleted_at IS NULL
                    GROUP BY o.date, oi.warehouse_id, oi.item_id
                ) oi ON d.date = oi.date AND d.item_id = oi.item_id AND oi.warehouse_id = d.warehouse_id

                LEFT JOIN (
                    SELECT mr.date, mr.warehouse_id, mrd.from_model_id AS item_id, COUNT(*) AS amount
                    FROM module_replacement_devices mrd
                    INNER JOIN module_replacements mr ON mrd.module_replacement_id = mr.id
                    WHERE mr.deleted_at IS NULL
                    GROUP BY mr.date, mr.warehouse_id, mrd.from_model_id
                ) mr_out ON d.date = mr_out.date AND d.item_id = mr_out.item_id AND mr_out.warehouse_id = d.warehouse_id

                LEFT JOIN (
                    SELECT mr.date, mr.warehouse_id, mrd.to_model_id AS item_id, COUNT(*) AS amount
                    FROM module_replacement_devices mrd
                    INNER JOIN module_replacements mr ON mrd.module_replacement_id = mr.id
                    WHERE mr.deleted_at IS NULL
                    GROUP BY mr.date, mr.warehouse_id, mrd.to_model_id
                ) mr_in ON d.date = mr_in.date AND d.item_id = mr_in.item_id AND mr_in.warehouse_id = d.warehouse_id

                LEFT JOIN returned_devices rd ON d.date = rd.date AND d.item_id = rd.item_id AND rd.warehouse_id = d.warehouse_id

                ORDER BY d.date, d.warehouse_id, d.item_id
             ),
             running_balance AS (
                 SELECT
                     transactions.*,
                     COALESCE(
                         (SELECT balance FROM previous_balance pb
                          WHERE pb.warehouse_id = transactions.warehouse_id
                            AND pb.item_id = transactions.item_id), 0
                     )
                         +
                     SUM(
                         receipt - outflow - repair_used +
                         transfer_in - transfer_out - order_items_amount -
                         replacement_out + replacement_in + returned
                     ) OVER (PARTITION BY warehouse_id, item_id ORDER BY date) as balance
                 FROM transactions
             )
        INSERT INTO warehouse_balances (warehouse_id, item_id, date, amount, created_at, updated_at)
        SELECT warehouse_id, item_id, date, balance, NOW(), NOW()
        FROM running_balance
        ON CONFLICT (warehouse_id, item_id, date)
        DO UPDATE SET
            amount = EXCLUDED.amount,
            updated_at = NOW()
        ';

        DB::statement($query, [
            'from_date' => $from_date,
            'return_type' => (new DeviceReturn)->getMorphClass(),
        ]);
    }

    public string $commandSignature = 'inventory:calculate-balance-from-date
                            {from_date? : Start date for balance calculation (Y-m-d)}';

    public string $commandDescription = 'Calculate inventory balance from a specific date';

    public function asCommand(Command $command): void
    {
        $this->handle(
            $command->argument('from_date') ?? '0001-01-01'
        );

        $command->info('Warehouses balances has been calculated successfully.');
    }
}
