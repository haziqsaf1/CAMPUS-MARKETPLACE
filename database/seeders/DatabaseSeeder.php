<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        User::factory()->create([
            'name' => 'Campus Admin',
            'email' => 'admin@student.edu.my',
            'matric_no' => 'ADMIN001',
            'role' => 'admin',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);

        User::factory()->create([
            'name' => 'Adam Fahmi',
            'email' => 'adam@student.edu.my',
            'matric_no' => 'A21EC0001',
            'role' => 'student',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);
    }
}