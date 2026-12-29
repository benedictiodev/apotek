<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\MasterPaymentMethod;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CompanySupplierBojongsariSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $companyApotekCijeruk = Company::query()->updateOrCreate(
            [
                "name" => "Bojongsari Farma",
                "type_subscription" => "free",
            ],
            [
                "name" => "Bojongsari Farma",
                "type_subscription" => "free",
                "type" => "SUPPLIER",
                'address' => 'cijeruk no 8 RT 003 , Rw 006, bojongsari , kec Bojongsoang , Kabupaten bandung , JAWA BARAT',
                'phone_number' => '081214193010',
                "subscription_fee" => 100000,
                "expired_date" => "2030-01-01 00:00:00",
                "grace_days_ended_at" => "2030-01-07 00:00:00",
                "settings_printer" => "Eppos 58mm",
            ]
        );

        User::query()->updateOrCreate(
            [
                'name' => 'Admin Supplier Cijeruk',
                'email' => 'adminsuppliercijeruk@mail.com',
            ],
            [
                'name' => 'Admin Supplier Cijeruk',
                'email' => 'adminsuppliercijeruk@mail.com',
                'password' => Hash::make("admin123"),
                'is_owner' => 1,
                'is_management' => 0,
                'company_id' => $companyApotekCijeruk->id,
                'username' => 'adminsuppliercijeruk',
                'address' => 'Jalan Admin No 100',
                'phone_number' => '08123456789',
            ]
        );

        User::query()->updateOrCreate(
            [
                'name' => 'Linda',
                'email' => 'supplierlinda@mail.com',
            ],
            [
                'name' => 'Linda',
                'email' => 'supplierlinda@mail.com',
                'password' => Hash::make("linda"),
                'is_owner' => 1,
                'is_management' => 0,
                'company_id' => $companyApotekCijeruk->id,
                'username' => 'adminsuppliercijeruk',
                'address' => 'Jalan Admin No 100',
                'phone_number' => '08123456789',
            ]
        );

        User::query()->updateOrCreate(
            [
                'name' => 'Gina',
                'email' => 'gina-supplier@mail.com',
            ],
            [
                'name' => 'Gina',
                'email' => 'gina-supplier@mail.com',
                'password' => Hash::make("password"),
                'is_owner' => 0,
                'is_management' => 0,
                'company_id' => $companyApotekCijeruk->id,
                'username' => 'gina',
                'address' => 'Jalan Admin No 100',
                'phone_number' => '08123456789',
            ]
        );

        User::query()->updateOrCreate(
            [
                'name' => 'Tiara',
                'email' => 'tiara-supplier@mail.com',
            ],
            [
                'name' => 'Tiara',
                'email' => 'tiara-supplier@mail.com',
                'password' => Hash::make("password"),
                'is_owner' => 0,
                'is_management' => 0,
                'company_id' => $companyApotekCijeruk->id,
                'username' => 'tiara',
                'address' => 'Jalan Admin No 100',
                'phone_number' => '08123456789',
            ]
        );

        User::query()->updateOrCreate(
            [
                'name' => 'Gadis',
                'email' => 'gadis-supplier@mail.com',
            ],
            [
                'name' => 'Gadis',
                'email' => 'gadis-supplier@mail.com',
                'password' => Hash::make("password"),
                'is_owner' => 0,
                'is_management' => 0,
                'company_id' => $companyApotekCijeruk->id,
                'username' => 'gadis',
                'address' => 'Jalan Admin No 100',
                'phone_number' => '08123456789',
            ]
        );

        $payment_methods_apotek = [
            [
                [
                    "name" => "TUNAI",
                    "company_id" => $companyApotekCijeruk->id,
                ],
                [
                    "name" => "TUNAI",
                    "company_id" => $companyApotekCijeruk->id,
                ],
            ],
            [
                [
                    "name" => "QRIS",
                    "company_id" => $companyApotekCijeruk->id,
                ],
                [
                    "name" => "QRIS",
                    "company_id" => $companyApotekCijeruk->id,
                ],
            ],
            [
                [
                    "name" => "TRANSFER",
                    "company_id" => $companyApotekCijeruk->id,
                ],
                [
                    "name" => "TRANSFER",
                    "company_id" => $companyApotekCijeruk->id,
                ],
            ],
        ];

        foreach ($payment_methods_apotek as $key => $value) {
            MasterPaymentMethod::query()->updateOrCreate($value[0], $value[1]);
        }

        $this->call(MasterPaymentTermSeeder::class);
    }
}
