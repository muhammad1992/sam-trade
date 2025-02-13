<?php

namespace Modules\Repair\Models;

use IbrahimBougaoua\FilamentSortOrder\Traits\SortOrder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Repair\Database\Factories\ServiceFactory;

/**
 * @mixin IdeHelperService
 */
class Service extends Model
{
    use HasFactory, SortOrder;

    protected static function newFactory(): ServiceFactory
    {
        return ServiceFactory::new();
    }

    protected $fillable = [
        'type_id',
        'name',
        'price',
        'title_uz',
        'title_ru',
        'description_uz',
        'description_ru',
        'status',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(DeviceType::class);
    }
}
