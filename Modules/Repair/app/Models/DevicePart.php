<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DevicePart extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'title_uz',
        'title_ru',
        'description_uz',
        'description_ru',
        'status',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(DeviceCategory::class, 'category_id');
    }
}
