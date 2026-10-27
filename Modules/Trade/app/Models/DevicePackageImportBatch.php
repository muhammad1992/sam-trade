<?php

namespace Modules\Trade\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Trade\Database\Factories\DevicePackageImportBatchFactory;

class DevicePackageImportBatch extends Model
{
    use HasFactory;

    protected $fillable = ['import_key', 'batch_number', 'user_id', 'result'];

    protected function casts(): array
    {
        return ['result' => 'array'];
    }

    protected static function newFactory(): DevicePackageImportBatchFactory
    {
        return DevicePackageImportBatchFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
