<?php

namespace Modules\Mobile\Models;

use Illuminate\Database\Eloquent\Model;

class MobileSaveRequest extends Model
{
    protected $fillable = ['request_key', 'operation', 'payload', 'payload_hash', 'created_by', 'result'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'result' => 'array'];
    }
}
