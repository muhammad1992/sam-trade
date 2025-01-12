<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RepairUsedService extends Model
{
    use SoftDeletes;

    protected $table = 'repair_used_services';

    protected $fillable = [
        'repair_id',
        'service_id',
        'amount',
        'price',
    ];

    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class,'repair_id','id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class,'service_id','id');
    }
}
