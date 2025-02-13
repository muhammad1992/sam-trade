<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Repair\Database\Factories\AccountNumberFactory;

/**
 * @mixin IdeHelperAccountNumber
 */
class AccountNumber extends Model
{
    use HasFactory;

    protected static function newFactory(): AccountNumberFactory
    {
        return AccountNumberFactory::new();
    }

    protected $fillable = [
        'company_id',
        'account_number',
        'bank_name',
        'mfo',
        'oked',
        'phone',
        'director_tin',
        'director_name',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
