<?php

namespace Database\Seeders;

use App\Models\ExpenseType;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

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
        // The first admin's password is made up here and shown once. It is never kept in the code.
        if (!User::where('role', 'admin')->exists()) {
            $password = Str::password(16, symbols: false);
            User::create([
                'name' => 'System Admin',
                'username' => 'admin',
                'email' => env('ADMIN_EMAIL', 'admin@microsystem.test'),
                'password' => $password,
                'role' => 'admin',
                'status' => 'active',
            ]);
            $this->command?->warn('First admin: ' . env('ADMIN_EMAIL', 'admin@microsystem.test') . " / {$password} (shown only once; change it under Employees)");
        }

        Group::firstOrCreate(['name' => 'Individual'], ['description' => 'Clients who are not in a group']);

        foreach (['Rent', 'Salaries', 'Transport', 'Utilities', 'Office Supplies', 'Other'] as $name) {
            ExpenseType::firstOrCreate(['name' => $name]);
        }
    }
}
