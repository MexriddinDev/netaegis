<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            ['Karimov Anvar', 'admin@netaegis.test', 'admin', 'Admin#12345'],
            ['Abduqahhorov Jahongir', 'auditor@netaegis.test', 'auditor', 'Password#123'],
            ['Rahimov Sardor', 'engineer@netaegis.test', 'engineer', 'Password#123'],
            ['Tursunova Madina', 'engineer2@netaegis.test', 'engineer', 'Password#123'],
            ['Yusupov Bobur', 'manager@netaegis.test', 'manager', 'Password#123'],
        ] as [$name, $email, $role, $password]) {
            User::updateOrCreate(['email' => $email], ['name' => $name, 'role' => $role, 'password' => $password, 'is_active' => true]);
        }
        $this->call(ControlSeeder::class);
        $this->call(DemoSeeder::class);
    }
}
