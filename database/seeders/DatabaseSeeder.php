<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@campusguard.edu.pk'], [
            'name' => 'CampusGuard Admin',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        User::updateOrCreate(['email' => 'student@campusguard.edu.pk'], [
            'name' => 'CampusGuard Student',
            'password' => 'password123',
            'role' => 'user',
        ]);

        foreach ([
            'Electronics & Gadgets',
            'ID Cards & Documents',
            'Books & Stationery',
            'Bags & Wallets',
            'Keys & Accessories',
            'Clothing & Wearables',
            'Other Items',
        ] as $name) {
            Category::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
