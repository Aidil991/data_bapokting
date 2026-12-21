<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'     => 'Administrator',
                'password' => 'admin12345',
                'role'     => 'admin',
            ]
        );

        User::firstOrCreate(
            ['email' => 'user@example.com'],
            [
                'name'     => 'User Contoh',
                'password' => 'user12345',
                'role'     => 'user',
            ]
        );

        User::firstOrCreate(
            ['email' => 'pedagang@example.com'],
            [
                'name'     => 'Pedagang Contoh',
                'password' => 'pedagang12345',
                'role'     => 'pedagang',
            ]
        );
    }
}