<?php

namespace Modules\Cash\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\database\factories\IncomeFactory;
use Modules\Repair\Models\Cashbox;

class Income extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): IncomeFactory
    {
        return IncomeFactory::new();
    }

    protected $fillable = [
        'cashbox_id',
        'currency_id',
        'amount',
        'note',
        'date',
    ];

    public function cashbox(): BelongsTo
    {
        return $this->belongsTo(Cashbox::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }
}
