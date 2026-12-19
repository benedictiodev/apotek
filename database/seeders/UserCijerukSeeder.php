<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserCijerukSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $companyApotekCijeruk = Company::query()->where("name", "Apotek Bojongsari Farma")->first();
        if ($companyApotekCijeruk) {

        }

        User::query()->updateOrCreate(
            [
                'name' => 'Admin Apotek Cijeruk',
                'email' => 'adminapotekcijeruk@mail.com',
            ],
            [
                'name' => 'Admin Apotek Cijeruk',
                'email' => 'adminapotekcijeruk@mail.com',
                'password' => Hash::make("benedictiodev123"),
                'is_owner' => 1,
                'is_management' => 0,
                'company_id' => $companyApotekCijeruk->id,
                'username' => 'adminapotekcijeruk',
                'address' => 'Jalan Admin No 100',
                'phone_number' => '08123456789',
            ]
        );

        User::query()->updateOrCreate(
            [
                'name' => 'Linda',
                'email' => 'ownerlinda@mail.com',
            ],
            [
                'name' => 'Linda',
                'email' => 'ownerlinda@mail.com',
                'password' => Hash::make("linda123"),
                'is_owner' => 1,
                'is_management' => 0,
                'company_id' => $companyApotekCijeruk->id,
                'username' => 'ownerlinda',
                'address' => 'Jalan Admin No 100',
                'phone_number' => '08123456789',
            ]
        );

        User::query()->updateOrCreate(
            [
                'name' => 'kasir1',
                'email' => 'kasir1@mail.com',
            ],
            [
                'name' => 'kasir1',
                'email' => 'kasir1@mail.com',
                'password' => Hash::make("password"),
                'is_owner' => 0,
                'is_management' => 0,
                'company_id' => $companyApotekCijeruk->id,
                'username' => 'kasir1',
                'address' => 'Jalan Admin No 100',
                'phone_number' => '08123456789',
            ]
        );

        User::query()->updateOrCreate(
            [
                'name' => 'kasir2',
                'email' => 'kasir2@mail.com',
            ],
            [
                'name' => 'kasir2',
                'email' => 'kasir2@mail.com',
                'password' => Hash::make("password"),
                'is_owner' => 0,
                'is_management' => 0,
                'company_id' => $companyApotekCijeruk->id,
                'username' => 'kasir2',
                'address' => 'Jalan Admin No 100',
                'phone_number' => '08123456789',
            ]
        );

        User::query()->updateOrCreate(
            [
                'name' => 'kasir3',
                'email' => 'kasir3@mail.com',
            ],
            [
                'name' => 'kasir3',
                'email' => 'kasir3@mail.com',
                'password' => Hash::make("password"),
                'is_owner' => 0,
                'is_management' => 0,
                'company_id' => $companyApotekCijeruk->id,
                'username' => 'kasir3',
                'address' => 'Jalan Admin No 100',
                'phone_number' => '08123456789',
            ]
        );
    }
}
