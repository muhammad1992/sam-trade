<?php

namespace Modules\Repair\Models;

use App\Models\CurrencyInnerRate;
use App\Models\Province;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Repair\Database\Factories\RepairFactory;
use Modules\Repair\Observers\RepairObserver;

#[ObservedBy([RepairObserver::class])]
class Repair extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): RepairFactory
    {
        return RepairFactory::new();
    }

    protected $fillable = [
        'contract_id',
        'province_id',
        'region_id',
        'receipt_date',
        'defect',
        'device_id',
        'result',
        'counter_from',
        'payment',
        'status',
        'mr_teibo',
        'repaired_at',
        'repaired_by',
        'seal_number',
        'gost_payment',
        'comment',
        'certificate_url',
        'certified_at',
        'certified_by',
        'issued_at',
        'issued_by',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $appends = ['debt'];

    public function getDebtAttribute()
    {
        $totalPayments = $this->payments()->sum('amount');

        return max($this->payment - $totalPayments, 0);
    }

    protected function casts(): array
    {
        return [
            'receipt_date' => 'date',
            'result' => 'array',
            'defect' => 'array',
            'repaired_at' => 'datetime'
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id', 'id');
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'province_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(RepairPayment::class, 'repair_id');
    }

    public function usedParts(): HasMany
    {
        return $this->hasMany(RepairUsedPart::class, 'repair_id');
    }

    public function usedServices(): HasMany
    {
        return $this->hasMany(RepairUsedService::class, 'repair_id');
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_id');
    }

    public function repairedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'repaired_by');
    }

    public function certifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'certified_by');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function totalContractSum(): int
    {
        $items_total = 0;

        if ($this->repaired_at) {

            $rate = CurrencyInnerRate::getRate($this->repaired_at->format('Y-m-d')) ?? 0;

            $this->usedServices->each(function (RepairUsedService $service) use (&$items_total, $rate) {
                $items_total += $service->amount * $service->price * $rate;
            });

            $this->usedParts->each(function (RepairUsedPart $part) use (&$items_total, $rate) {
                $items_total += $part->amount * $part->price * $rate;
            });
        }

        return (int)($items_total + $this->gost_payment);
    }

    public function diagnosticsPayment()
    {
        return $this->payments()->withoutTrashed()
            ->where('for_diagnostics', true)
            ->sum('amount_uzs');
    }
}
