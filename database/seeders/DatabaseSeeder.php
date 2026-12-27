<?php

namespace Database\Seeders;

use App\Models\ExpenseType;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the records the system cannot be used without: there is no screen
     * for creating the first admin, client groups or expense types.
     *
     * Safe to run more than once; existing records are left as they are.
     */
    public function run(): void
    {
        // Local development login only. Change this password before real use.
        User::firstOrCreate(
            ['email' => 'admin@microsystem.test'],
            [
                'name' => 'System Admin',
                'username' => 'admin',
                'password' => 'Admin@12345',
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        Group::firstOrCreate(['name' => 'Individual'], ['description' => 'Clients who are not in a group']);

        foreach (['Rent', 'Salaries', 'Transport', 'Utilities', 'Office Supplies', 'Other'] as $name) {
            ExpenseType::firstOrCreate(['name' => $name]);
        }
    }
}
