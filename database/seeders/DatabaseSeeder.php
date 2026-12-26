<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'adminpasar@gmail.com'],
            ['name' => 'Admini Pasar', 'password' => 'lapakRame-pasar27', 'role' => 'admin']
        );

        User::where('role', 'user')
            ->where('email', '!=', 'disperindagkop@gmail.com')
            ->delete();

        User::updateOrCreate(
            ['email' => 'disperindagkop@gmail.com'],
            [
                'name'     => 'Disperindagkop',
                'username' => 'disperindagkop',
                'password' => 'Karawang-Dagang-2027',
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