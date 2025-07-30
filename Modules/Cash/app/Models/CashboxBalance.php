<?php

namespace Modules\Cash\Models;

use DB;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin IdeHelperCashboxBalance
 */
class CashboxBalance extends Model
{
    protected $fillable = [
        'date',
        'cashbox_id',
        'currency_id',
        'amount'
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'amount' => 'decimal:2'
    ];

    public function cashbox(): BelongsTo
    {
        return $this->belongsTo(Cashbox::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public static function getBalancesByCashbox($date, $cashboxId = null, $endOfDate = true): Collection
    {
        $balanceQuery = CashboxBalance::query()
            ->select([
                'ranked_balances.cashbox_id',
                'ranked_balances.currency_id',
                DB::raw('COALESCE(ranked_balances.amount, 0) as amount'),
            ]);

        if ($cashboxId) {
            $balanceQuery->addSelect('cashboxes.name as cashbox_name');
        }

        $balanceQuery->fromSub(function ($query) use ($date, $cashboxId, $endOfDate) {
            $query->select([
                'cashbox_id',
                'currency_id',
                'amount',
            ]);
            if ($cashboxId) {
                $query->addSelect(
                    DB::raw('ROW_NUMBER() OVER (PARTITION BY currency_id ORDER BY date DESC) AS rn')
                );
            } else {
                $query->addSelect(
                    DB::raw('ROW_NUMBER() OVER (PARTITION BY cashbox_id, currency_id ORDER BY date DESC) AS rn')
                );
            }
            $query->from('cashbox_balances')
                ->where('date', ($endOfDate ? '<=' : '<'), $date);
            if ($cashboxId) {
                $query->where('cashbox_id', $cashboxId);
            }
        }, 'ranked_balances');

        if ($cashboxId) {
            $balanceQuery->leftJoin('cashboxes', 'cashboxes.id', '=', 'ranked_balances.cashbox_id');
        }

        return $balanceQuery->where('rn', 1)->get();
    }
}
