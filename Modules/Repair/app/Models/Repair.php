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
