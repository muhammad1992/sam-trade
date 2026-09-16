<?php

namespace Modules\Mobile\Models;

use Illuminate\Database\Eloquent\Model;

class MobileSaveRequestAttempt extends Model
{
    protected $fillable = [
        'operation', 'request_key', 'created_by', 'raw_body', 'raw_body_encoding',
        'content_type', 'response_status', 'response_body', 'exception_class',
        'exception_message', 'completed_at',
    ];

    protected function casts(): array
    {
        return ['response_status' => 'integer', 'completed_at' => 'datetime'];
    }
}
