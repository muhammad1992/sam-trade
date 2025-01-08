<?php

namespace Modules\Repair\Models;

use App\Models\Province;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Inventory\Models\RepairUsedPart;
use Modules\Inventory\Models\RepairUsedService;
use Modules\Repair\Database\Factories\RepairFactory;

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
        'status',
        'verification_date',
        'seal_number',
        'gost_payment',
        'comment',
        'submitted',
        'submitted_date',
        'repaired_by',
    ];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id', 'id');
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(RepairPayment::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function repairedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'repaired_by');
    }

    public function usedParts(): HasMany
    {
        return $this->hasMany(RepairUsedPart::class);
    }

    public function usedServices(): HasMany
    {
        return $this->hasMany(RepairUsedService::class);
    }

    public function totalContactSum()
    {
        $items_total = 0;
//      $currency_rate = (int)CurrencyInnerRate::getRate($this->verification_date);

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

    protected function casts(): array
    {
        return [
            'receipt_date' => 'date',
            'verification_date' => 'date',
            'submitted' => 'boolean',
            'submitted_date' => 'date',
        ];
    }
}
