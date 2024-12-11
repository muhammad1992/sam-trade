<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Repair\Database\Factories\ContractFactory;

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
        'account_number_id',
        'contragent_id',
        'device_id',
        'defect',
        'company_id',
    ];

    public function contragent(): BelongsTo
    {
        return $this->belongsTo(Contragent::class);
    }

    public function repair(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Repair::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function account_number(): BelongsTo
    {
        return $this->belongsTo(AccountNumber::class);
    }
}
