<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Repair\Database\Factories\ContractFactory;
use Modules\Repair\Observers\ContractObserver;

#[ObservedBy([ContractObserver::class])]
class Contract extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): ContractFactory
    {
        return ContractFactory::new();
    }

    protected $fillable = [
        'number',
        'date',
        'contragent_id',
        'account_number_id',
    ];

    public function contragent(): BelongsTo
    {
        return $this->belongsTo(Contragent::class);
    }

    public function accountNumber(): BelongsTo
    {
        return $this->belongsTo(AccountNumber::class);
    }

    public function repair(): HasOne
    {
        return $this->hasOne(Repair::class, 'contract_id', 'id')
            ->withTrashed();
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }
}
