<?php

namespace Modules\Cash\Actions;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

class CalculateCashboxBalanceForCashbox
{
    use AsAction;

    public function handle($from_date, $cashbox_id)
    {
        //todo fix for: SQLSTATE[21000]: Cardinality violation: 7 ERROR: more than one row returned by a subquery used as an expression

        //do below with using postgres "WINDOW FUNCTION OVER (PARTITION BY currency_id ORDER BY date)" and "WITH"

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
            SELECT
                currency_id,
                COALESCE(amount, 0) AS balance
            FROM (
                     SELECT
                         currency_id,
                         amount,
                         ROW_NUMBER() OVER (
                             PARTITION BY currency_id
                             ORDER BY date DESC
                             ) AS rn
                     FROM cashbox_balances
                     WHERE
                         cashbox_id = :cashbox_id
                       AND date < CAST(:from_date AS DATE)
                 ) AS ranked_balances
            WHERE rn = 1
        ),
             combinations AS (
             SELECT date, currency_id
             FROM incomes
             WHERE cashbox_id = :cashbox_id AND date >= :from_date AND deleted_at IS NULL
             UNION
             SELECT date, currency_id
             FROM expenses
             WHERE cashbox_id = :cashbox_id AND date >= :from_date AND deleted_at IS NULL
             UNION
             SELECT date, currency_id
             FROM repair_payments
             WHERE cashbox_id = :cashbox_id AND date >= :from_date AND deleted_at IS NULL
             UNION
             SELECT date, from_currency_id AS currency_id
             FROM currency_exchanges
             WHERE cashbox_id = :cashbox_id AND date >= :from_date AND deleted_at IS NULL
             UNION
             SELECT date, to_currency_id AS currency_id
             FROM currency_exchanges
             WHERE cashbox_id = :cashbox_id AND date >= :from_date AND deleted_at IS NULL
             UNION
             SELECT date, currency_id
             FROM cashbox_transfers
             WHERE (from_cashbox_id = :cashbox_id OR to_cashbox_id = :cashbox_id)
               AND date >= :from_date AND deleted_at IS NULL
             UNION
             SELECT date, currency_id
             FROM order_changes
             WHERE cashbox_id = :cashbox_id AND date >= :from_date AND deleted_at IS NULL
         ),
             transactions AS (
                 SELECT d.date::date AS date,
                        d.currency_id,
                        COALESCE(i.amount, 0) AS income,
                        COALESCE(e.amount, 0) AS expense,
                        COALESCE(rp.amount, 0) AS repair_payment,
                        COALESCE(ce_out.amount, 0) AS exchange_out,
                        COALESCE(ce_in.amount, 0) AS exchange_in,
                        COALESCE(ct_in.amount, 0) AS transfer_in,
                        COALESCE(ct_out.amount, 0) AS transfer_out,
                        COALESCE(oc.amount, 0) AS order_change
                 FROM combinations d
                LEFT JOIN (
                     SELECT date, currency_id, SUM(amount) AS amount
                     FROM incomes
                     WHERE cashbox_id = :cashbox_id AND deleted_at IS NULL
                     GROUP BY date, currency_id
                 ) i ON d.date = i.date AND d.currency_id = i.currency_id
                LEFT JOIN (
                     SELECT date, currency_id, SUM(amount) AS amount
                     FROM expenses
                     WHERE cashbox_id = :cashbox_id AND deleted_at IS NULL
                     GROUP BY date, currency_id
                 ) e ON d.date = e.date AND d.currency_id = e.currency_id
                LEFT JOIN (
                     SELECT date, currency_id, SUM(amount) AS amount
                     FROM repair_payments
                     WHERE cashbox_id = :cashbox_id AND deleted_at IS NULL
                     GROUP BY date, currency_id
                 ) rp ON d.date = rp.date AND d.currency_id = rp.currency_id
                LEFT JOIN (
                     SELECT date, from_currency_id AS currency_id, SUM(from_amount) AS amount
                     FROM currency_exchanges
                     WHERE cashbox_id = :cashbox_id AND deleted_at IS NULL
                     GROUP BY date, from_currency_id
                 ) ce_out ON d.date = ce_out.date AND d.currency_id = ce_out.currency_id
                LEFT JOIN (
                     SELECT date, to_currency_id AS currency_id, SUM(to_amount) AS amount
                     FROM currency_exchanges
                     WHERE cashbox_id = :cashbox_id AND deleted_at IS NULL
                     GROUP BY date, to_currency_id
                 ) ce_in ON d.date = ce_in.date AND d.currency_id = ce_in.currency_id
                LEFT JOIN (
                     SELECT date, currency_id, SUM(amount) AS amount
                     FROM cashbox_transfers
                     WHERE to_cashbox_id = :cashbox_id AND deleted_at IS NULL
                     GROUP BY date, currency_id
                 ) ct_in ON d.date = ct_in.date AND d.currency_id = ct_in.currency_id
                LEFT JOIN (
                     SELECT date, currency_id, SUM(amount) AS amount
                     FROM cashbox_transfers
                     WHERE from_cashbox_id = :cashbox_id AND deleted_at IS NULL
                     GROUP BY date, currency_id
                 ) ct_out ON d.date = ct_out.date AND d.currency_id = ct_out.currency_id
                 LEFT JOIN (
                     SELECT date, currency_id, SUM(amount) AS amount
                     FROM order_changes
                     WHERE cashbox_id = :cashbox_id AND deleted_at IS NULL
                     GROUP BY date, currency_id
                 ) oc ON d.date = oc.date AND d.currency_id = oc.currency_id
                 ORDER BY d.date, d.currency_id
             ),
             running_balance AS (
                 SELECT
                     transactions.*,
                     COALESCE(
                             (SELECT balance FROM previous_balance pb
                              WHERE pb.currency_id = transactions.currency_id), 0
                     )
                         +
                     SUM(
                     income - expense + repair_payment +
                     exchange_in - exchange_out +
                     transfer_in - transfer_out - order_change
                        ) OVER (PARTITION BY currency_id ORDER BY date) as balance
                 FROM transactions
             )
        -- select
        --     running_balance.*
        -- from running_balance
        -- order by date asc, currency_id asc
        INSERT INTO cashbox_balances (cashbox_id, currency_id, date, amount, created_at, updated_at)
        SELECT :cashbox_id, currency_id, date, balance, NOW(), NOW()
        FROM running_balance
        ON CONFLICT (cashbox_id, currency_id, date)
        DO UPDATE SET
            amount = EXCLUDED.amount,
            updated_at = NOW()
        ";

        DB::statement($query, [
            'from_date' => $from_date,
            'cashbox_id' => $cashbox_id,
        ]);
    }

    public string $commandSignature = 'cash:calculate-balance-for-cashbox
                            {from_date : Start date for balance calculation (Y-m-d)}
                            {cashbox_id : ID of the cashbox}';

    public string $commandDescription = 'Calculate cashbox balance from a specific date';

    public function asCommand(Command $command)
    {
        $this->handle(
            $command->argument('from_date'),
            $command->argument('cashbox_id')
        );

        $command->info('Cashbox balance has been calculated successfully.');
    }

}
