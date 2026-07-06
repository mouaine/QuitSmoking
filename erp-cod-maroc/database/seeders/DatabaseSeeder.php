<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Setting::firstOrCreate([], [
            'company_name' => 'ERP COD Maroc',
            'domain' => 'erp.solutions-digital.net',
            'currency' => 'MAD',
            'default_delivery_fee' => 35,
        ]);

        User::firstOrCreate(
            ['email' => 'admin@erp.local'],
            [
                'name' => 'Administrateur',
                'password' => Hash::make('Admin12345!'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );
    }
}
