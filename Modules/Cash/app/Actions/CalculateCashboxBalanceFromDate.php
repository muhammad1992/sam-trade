<?php

namespace Modules\Cash\Actions;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Cash\Models\CashboxBalance;

class CalculateCashboxBalanceFromDate
{
    use AsAction;

    public function handle($from_date = '0001-01-01')
    {
        CashboxBalance::query()
            ->where('date', '>=', $from_date)
            ->delete();

        // do below with using postgres "WINDOW FUNCTION OVER (PARTITION BY cashbox_id, currency_id ORDER BY date)" and "WITH"

        // get previous balance (<$from_balance) from cashbox_balance where currency_id=$currency_id

        // add incomes where currency_id=$currency_id

        // minus expenses where currency_id=$currency_id

        // add repair_payments where currency_id=$currency_id

        // add currency_exchanges where to_currency_id=$currency_id

        // minus currency_exchanges where from_currency_id=$currency_id

        // add cashbox_transfers where to_cashbox_id=$cashbox_id and currency_id=$currency_id

        // minus cashbox_transfers where from_cashbox_id=$cashbox_id and currency_id=$currency_id

        // save balances to cashbox_balance

        $query = '
        WITH previous_balance AS (
            SELECT
                cashbox_id,
                currency_id,
                COALESCE(amount, 0) AS balance
            FROM (
                     SELECT
                         cashbox_id,
                         currency_id,
                         amount,
                         ROW_NUMBER() OVER (
                             PARTITION BY cashbox_id, currency_id
                             ORDER BY date DESC
                             ) AS rn
                     FROM cashbox_balances
                     WHERE
                         date < CAST(:from_date AS DATE)
                 ) AS ranked_balances
            WHERE rn = 1
        ),
             combinations AS (
                 Select DISTINCT date, cashbox_id, currency_id FROM (
                      SELECT date, cashbox_id, currency_id FROM incomes
                      WHERE date >= :from_date AND deleted_at IS NULL
                      UNION
                      SELECT date, cashbox_id, currency_id FROM expenses
                      WHERE date >= :from_date AND deleted_at IS NULL
                      UNION
                      SELECT date, cashbox_id, currency_id FROM repair_payments
                      WHERE date >= :from_date AND deleted_at IS NULL
                      UNION
                      SELECT date, cashbox_id, from_currency_id AS currency_id FROM currency_exchanges
                      WHERE date >= :from_date AND deleted_at IS NULL
                      UNION
                      SELECT date, cashbox_id, to_currency_id AS currency_id FROM currency_exchanges
                      WHERE date >= :from_date AND deleted_at IS NULL
                      UNION
                      SELECT date, from_cashbox_id as cashbox_id, currency_id
                      FROM cashbox_transfers
                      WHERE date >= :from_date AND deleted_at IS NULL
                      UNION
                      SELECT date, to_cashbox_id as cashbox_id, currency_id
                      FROM cashbox_transfers
                      WHERE date >= :from_date AND deleted_at IS NULL
                      UNION
                      SELECT date, cashbox_id, currency_id FROM order_payments
                      WHERE date >= :from_date AND deleted_at IS NULL
                      UNION
                      SELECT date, cashbox_id, currency_id FROM order_changes
                      WHERE date >= :from_date AND deleted_at IS NULL
                      UNION
                      SELECT date, cashbox_id, currency_id FROM device_return_payments
                      WHERE date >= :from_date AND deleted_at IS NULL
                  ) dates
             ),
             transactions AS (
                 SELECT d.date::date AS date,
                        d.cashbox_id,
                        d.currency_id,
                        COALESCE(i.amount, 0) AS income,
                        COALESCE(e.amount, 0) AS expense,
                        COALESCE(rp.amount, 0) AS repair_payment,
                        COALESCE(ce_out.amount, 0) AS exchange_out,
                        COALESCE(ce_in.amount, 0) AS exchange_in,
                        COALESCE(ct_in.amount, 0) AS transfer_in,
                        COALESCE(ct_out.amount, 0) AS transfer_out,
                        COALESCE(op.amount, 0) AS order_payment,
                        COALESCE(oc.amount, 0) AS order_change,
                        COALESCE(drp.amount, 0) AS device_return_payment
                 FROM combinations d
                LEFT JOIN (
                     SELECT date, cashbox_id, currency_id, SUM(amount) AS amount
                     FROM incomes
                     WHERE deleted_at IS NULL
                     GROUP BY date, cashbox_id, currency_id
                 ) i ON d.date = i.date AND d.currency_id = i.currency_id and i.cashbox_id=d.cashbox_id
                LEFT JOIN (
                     SELECT date, cashbox_id, currency_id, SUM(amount) AS amount
                     FROM expenses
                     WHERE deleted_at IS NULL
                     GROUP BY date, cashbox_id, currency_id
                 ) e ON d.date = e.date AND d.currency_id = e.currency_id and e.cashbox_id=d.cashbox_id
                LEFT JOIN (
                     SELECT date, cashbox_id, currency_id, SUM(amount) AS amount
                     FROM repair_payments
                     WHERE deleted_at IS NULL
                     GROUP BY date, cashbox_id, currency_id
                 ) rp ON d.date = rp.date AND d.currency_id = rp.currency_id and rp.cashbox_id=d.cashbox_id
                LEFT JOIN (
                     SELECT date, cashbox_id, from_currency_id AS currency_id, SUM(from_amount) AS amount
                     FROM currency_exchanges
                     WHERE deleted_at IS NULL
                     GROUP BY date, cashbox_id, from_currency_id
                 ) ce_out ON d.date = ce_out.date AND d.currency_id = ce_out.currency_id and ce_out.cashbox_id=d.cashbox_id
                LEFT JOIN (
                     SELECT date, cashbox_id, to_currency_id AS currency_id, SUM(to_amount) AS amount
                     FROM currency_exchanges
                     WHERE deleted_at IS NULL
                     GROUP BY date, cashbox_id, to_currency_id
                 ) ce_in ON d.date = ce_in.date AND d.currency_id = ce_in.currency_id and ce_in.cashbox_id=d.cashbox_id
                LEFT JOIN (
                     SELECT date, to_cashbox_id as cashbox_id, currency_id, SUM(amount) AS amount
                     FROM cashbox_transfers
                     WHERE deleted_at IS NULL
                     GROUP BY date, to_cashbox_id, currency_id
                 ) ct_in ON d.date = ct_in.date AND d.currency_id = ct_in.currency_id and ct_in.cashbox_id=d.cashbox_id
                LEFT JOIN (
                     SELECT date, from_cashbox_id as cashbox_id, currency_id, SUM(amount) AS amount
                     FROM cashbox_transfers
                     WHERE deleted_at IS NULL
                     GROUP BY date, from_cashbox_id, currency_id
                 ) ct_out ON d.date = ct_out.date AND d.currency_id = ct_out.currency_id and ct_out.cashbox_id=d.cashbox_id
                 LEFT JOIN (
                     SELECT date, cashbox_id, currency_id, SUM(amount) AS amount
                     FROM order_payments
                     WHERE deleted_at IS NULL
                     GROUP BY date, cashbox_id, currency_id
                 ) op ON d.date = op.date AND d.currency_id = op.currency_id and op.cashbox_id=d.cashbox_id
                 LEFT JOIN (
                     SELECT date, cashbox_id, currency_id, SUM(amount) AS amount
                     FROM order_changes
                     WHERE deleted_at IS NULL
                     GROUP BY date, cashbox_id, currency_id
                 ) oc ON d.date = oc.date AND d.currency_id = oc.currency_id and oc.cashbox_id=d.cashbox_id
                 LEFT JOIN (
                     SELECT date, cashbox_id, currency_id, SUM(amount) AS amount
                     FROM device_return_payments
                     WHERE deleted_at IS NULL
                     GROUP BY date, cashbox_id, currency_id
                 ) drp ON d.date = drp.date AND d.currency_id = drp.currency_id and drp.cashbox_id=d.cashbox_id
                 ORDER BY d.date, d.cashbox_id, d.currency_id
             ),
             running_balance AS (
                 SELECT
                     transactions.*,
                     COALESCE(
                         (SELECT balance FROM previous_balance pb
                          WHERE pb.cashbox_id = transactions.cashbox_id
                            AND pb.currency_id = transactions.currency_id), 0
                     )
                         +
                     SUM(
                         income - expense + repair_payment +
                         exchange_in - exchange_out +
                         transfer_in - transfer_out + order_payment - order_change
                         - device_return_payment
                     ) OVER (PARTITION BY cashbox_id, currency_id ORDER BY date) as balance
                 FROM transactions
             )
        -- select
        --     running_balance.*
        -- from running_balance
        -- order by date asc, cashbox_id asc, currency_id asc
        INSERT INTO cashbox_balances (cashbox_id, currency_id, date, amount, created_at, updated_at)
        SELECT cashbox_id, currency_id, date, balance, NOW(), NOW()
        FROM running_balance
        ON CONFLICT (cashbox_id, currency_id, date)
        DO UPDATE SET
            amount = EXCLUDED.amount,
            updated_at = NOW()
        ';

        DB::statement($query, [
            'from_date' => $from_date,
        ]);
    }

    public string $commandSignature = 'cash:calculate-balance-from-date
                            {from_date? : Start date for balance calculation (Y-m-d)}';

    public string $commandDescription = 'Calculate cashbox balance from a specific date';

    public function asCommand(Command $command)
    {
        $this->handle(
            $command->argument('from_date') ?? '0001-01-01'
        );

        $command->info('Cashboxes balances has been calculated successfully.');
    }
}
