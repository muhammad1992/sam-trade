<?php

namespace Modules\Repair\Models;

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

    public function totalContactSum()
    {
        $items_total = 0;
//      $currency_rate = (int)CurrencyInnerRate::getRate($this->repaired_at);

        $used_items = [
            'services' => [],
            'parts' => [],
        ];

        $this->usedServices->each(function (RepairUsedService $service) use (&$used_items) {
            $type = $service->service->type_id ? 'services' : 'top_services';

            $used_items[$type][$service->service_id] = [
                'amount' => $service->amount,
                'price' => $service->price,
            ];
        });

        $this->usedParts->each(function (RepairUsedPart $part) use (&$used_items) {
            $used_items['parts'][$part->part_id] = [
                'amount' => $part->amount,
                'price' => $part->price,
            ];
        });


        foreach ($used_items['services'] as $service) {
            $items_total += $service['amount'] * $service['price'];
        }

        foreach ($used_items['parts'] as $part) {
            $items_total += $part['amount'] * $part['price'];
        }

//      $items_total_in_sum = $items_total * $currency_rate;

        return $items_total + $this->gost_payment;
    }

    public function diagnosticsPayment()
    {
        return $this->payments()->withoutTrashed()
            ->where('for_diagnostics', true)
            ->sum('amount');
    }
}
