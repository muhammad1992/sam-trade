<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Repair\Database\Factories\CompanyFactory;

/**
 * @mixin IdeHelperCompany
 */
class Company extends Model
{
    use HasFactory;

    const STATUS_ACTIVE = 1;
    const STATUS_INACTIVE = 0;

    protected static function newFactory(): CompanyFactory
    {
        return CompanyFactory::new();
    }

    protected $fillable = [
        'tin',
        'name',
        'address',
        'status',
    ];

    public function accountNumbers(): HasMany
    {
        return $this->hasMany(AccountNumber::class);
    }
}
