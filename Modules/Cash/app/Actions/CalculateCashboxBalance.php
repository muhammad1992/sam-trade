<?php

namespace Modules\Cash\Actions;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

class CalculateCashboxBalance
{
    use AsAction;

    public function handle($from_date, $cashbox_id, $currency_id)
    {
        //todo: yaxshilab tekshirish kerak to'gri ishlayotganiga

        //do below with using postgres "WINDOW FUNCTION OVER (ORDER BY date)" and "WITH"

        //get previous balance (<$from_balance) from cashbox_balance where currency_id=$currency_id

        //add incomes where currency_id=$currency_id

        //minus expenses where currency_id=$currency_id

        //add repair_payments where currency_id=$currency_id

        //add currency_exchanges where to_currency_id=$currency_id

        //minus currency_exchanges where from_currency_id=$currency_id

        //add cashbox_transfers where to_cashbox_id=$cashbox_id and currency_id=$currency_id

        //minus cashbox_transfers where from_cashbox_id=$cashbox_id and currency_id=$currency_id

        //save balances to cashbox_balance

        $query = "
        WITH previous_balance AS (
            SELECT COALESCE(amount, 0) as balance
            FROM cashbox_balances
            WHERE cashbox_id = :cashbox_id
              AND currency_id = :currency_id
              AND date < CAST(:from_date AS date)
            ORDER BY date DESC
            LIMIT 1
        ),
             transactions AS (
                 SELECT
                     dates.date::date as date,
                     COALESCE(i.total, 0) as income,
                     COALESCE(e.total, 0) as expense,
                     COALESCE(rp.total, 0) as repair_payment,
                     COALESCE(ce_in.total, 0) as exchange_in,
                     COALESCE(ce_out.total, 0) as exchange_out,
                     COALESCE(ct_in.total, 0) as transfer_in,
                     COALESCE(ct_out.total, 0) as transfer_out,
                     COALESCE(oc.total, 0) as order_change
                 FROM (
                          SELECT DISTINCT date
                          FROM (
                                   SELECT date FROM incomes
                                   WHERE cashbox_id = :cashbox_id AND currency_id = :currency_id
                                     AND date >= :from_date AND deleted_at IS NULL
                                   UNION ALL
                                   SELECT date FROM expenses
                                   WHERE cashbox_id = :cashbox_id AND currency_id = :currency_id
                                     AND date >= :from_date AND deleted_at IS NULL
                                   UNION ALL
                                   SELECT date FROM repair_payments
                                   WHERE cashbox_id = :cashbox_id AND currency_id = :currency_id
                                     AND date >= :from_date AND deleted_at IS NULL
                                   UNION ALL
                                   SELECT date FROM currency_exchanges
                                   WHERE cashbox_id = :cashbox_id
                                     AND (from_currency_id = :currency_id OR to_currency_id = :currency_id)
                                     AND date >= :from_date AND deleted_at IS NULL
                                   UNION ALL
                                   SELECT date FROM cashbox_transfers
                                   WHERE (from_cashbox_id = :cashbox_id OR to_cashbox_id = :cashbox_id)
                                     AND currency_id = :currency_id
                                     AND date >= :from_date AND deleted_at IS NULL
                                   UNION ALL
                                   SELECT date FROM order_changes
                                   WHERE cashbox_id = :cashbox_id AND currency_id = :currency_id
                                     AND date >= :from_date AND deleted_at IS NULL
                               ) all_dates
                      ) dates
                LEFT JOIN (
                     SELECT date, SUM(amount) as total
                     FROM incomes
                     WHERE cashbox_id = :cashbox_id AND currency_id = :currency_id AND deleted_at IS NULL
                     GROUP BY date
                 ) i ON dates.date = i.date
                LEFT JOIN (
                     SELECT date, SUM(amount) as total
                     FROM expenses
                     WHERE cashbox_id = :cashbox_id AND currency_id = :currency_id AND deleted_at IS NULL
                     GROUP BY date
                 ) e ON dates.date = e.date
                LEFT JOIN (
                     SELECT date, SUM(amount) as total
                     FROM repair_payments
                     WHERE cashbox_id = :cashbox_id AND currency_id = :currency_id AND deleted_at IS NULL
                     GROUP BY date
                 ) rp ON dates.date = rp.date
                LEFT JOIN (
                     SELECT date, SUM(to_amount) as total
                     FROM currency_exchanges
                     WHERE cashbox_id = :cashbox_id AND to_currency_id = :currency_id AND deleted_at IS NULL
                     GROUP BY date
                 ) ce_in ON dates.date = ce_in.date
                LEFT JOIN (
                     SELECT date, SUM(from_amount) as total
                     FROM currency_exchanges
                     WHERE cashbox_id = :cashbox_id AND from_currency_id = :currency_id AND deleted_at IS NULL
                     GROUP BY date
                 ) ce_out ON dates.date = ce_out.date
                LEFT JOIN (
                     SELECT date, SUM(amount) as total
                     FROM cashbox_transfers
                     WHERE to_cashbox_id = :cashbox_id AND currency_id = :currency_id AND deleted_at IS NULL
                     GROUP BY date
                 ) ct_in ON dates.date = ct_in.date
                LEFT JOIN (
                     SELECT date, SUM(amount) as total
                     FROM cashbox_transfers
                     WHERE from_cashbox_id = :cashbox_id AND currency_id = :currency_id AND deleted_at IS NULL
                     GROUP BY date
                 ) ct_out ON dates.date = ct_out.date
                LEFT JOIN (
                     SELECT date, SUM(amount) as total
                     FROM order_changes
                     WHERE cashbox_id = :cashbox_id AND currency_id = :currency_id AND deleted_at IS NULL
                     GROUP BY date
                 ) oc ON dates.date = oc.date
             ),
             running_balance AS (
                 SELECT *,
                        COALESCE((SELECT balance FROM previous_balance), 0) +
                        SUM(income - expense + repair_payment + exchange_in - exchange_out + transfer_in - transfer_out - order_change)
                        OVER (ORDER BY date) as balance
                 FROM transactions
             )
        INSERT INTO cashbox_balances (cashbox_id, currency_id, date, amount, created_at, updated_at)
        SELECT :cashbox_id, :currency_id, date, balance, NOW(), NOW()
        FROM running_balance
        ON CONFLICT (cashbox_id, currency_id, date)
        DO UPDATE SET
            amount = EXCLUDED.amount,
            updated_at = NOW()
        ";

        DB::statement($query, [
            'cashbox_id' => $cashbox_id,
            'currency_id' => $currency_id,
            'from_date' => $from_date,
        ]);
    }

    public string $commandSignature = 'cash:calculate-balance
                            {from_date : Start date for balance calculation (Y-m-d)}
                            {cashbox_id : ID of the cashbox}
                            {currency_id : ID of the currency}';

    public string $commandDescription = 'Calculate cashbox balance from a specific date';

    public function asCommand(Command $command)
    {
        $this->handle(
            $command->argument('from_date'),
            $command->argument('cashbox_id'),
            $command->argument('currency_id')
        );

        $command->info('Cashbox balance has been calculated successfully.');
    }

}
