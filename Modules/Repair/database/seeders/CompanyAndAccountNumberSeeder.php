<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\AccountNumber;
use Modules\Repair\Models\Company;

class CompanyAndAccountNumberSeeder extends Seeder
{
    public function run(): void
    {
        $company = \Modules\Repair\Models\Company::firstOrCreate([
            'tin' => '309211918',
        ], [
            'name' => '"SAM ELEKTROHISOBLAGICH" MCHJ',
            'address' => 'O\'zbekiston, Samarqand sh, Saidrizo Alizoda MFY, Amir Temur ko’chasi 152-uy',
            'status' => Company::STATUS_ACTIVE
        ]);

        $accountNumber = AccountNumber::firstOrCreate([
            'company_id' => $company->id,
            'account_number' => '20208000305481312001',
        ], [
            'bank_name' => 'Ipak yuli',
            'mfo' => '01133',
            'oked' => '79994',
            'phone' => '+998(33)911-24-44',
            'director_name' => 'XALIMOV JAXONGIR ABDUSAIDOVICH',
            'director_tin' => '601599985',
        ]);

    }
}
