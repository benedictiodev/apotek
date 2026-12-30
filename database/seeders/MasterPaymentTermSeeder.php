<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\MasterPaymentTerm;
use Illuminate\Database\Seeder;

class MasterPaymentTermSeeder extends Seeder
{
    /**
     * Isi pilihan jatuh tempo bawaan untuk seluruh company yang sudah ada.
     */
    public function run(): void
    {
        Company::query()->each(function (Company $company) {
            MasterPaymentTerm::seedDefaultsForCompany($company->id);
        });
    }
}
