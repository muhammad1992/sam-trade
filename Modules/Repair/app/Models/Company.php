<?php

namespace Modules\Repair\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Repair\Database\Factories\CompanyFactory;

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

    public function account_numbers()
    {
        return $this->hasMany(AccountNumber::class);
    }
}
