<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DevicePart extends Model
{
    use HasFactory;

    protected $fillable = [
        'type_id',
        'name',
        'title_uz',
        'title_ru',
        'description_uz',
        'description_ru',
        'status',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(DeviceType::class, 'type_id');
    }
}
