<?php

namespace Modules\Trade\Models;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\ModuleTypeEnum;
use Modules\Trade\Observers\ModuleReplacementObserver;

/**
 * @property Carbon $date
 * @property ModuleTypeEnum $new_module
 */
#[ObservedBy([ModuleReplacementObserver::class])]
class ModuleReplacement extends Model
{
    use SoftDeletes {
        restore as private restoreWithoutTransaction;
    }

    public function delete(): ?bool
    {
        return $this->getConnection()->transaction(fn (): ?bool => parent::delete());
    }

    public function restore(): bool
    {
        return $this->getConnection()->transaction(fn (): bool => $this->restoreWithoutTransaction());
    }

    protected $fillable = [
        'date',
        'warehouse_id',
        'new_module',
        'note',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'new_module' => ModuleTypeEnum::class,
        ];
    }

    public function devices(): HasMany
    {
        return $this->hasMany(ModuleReplacementDevice::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
