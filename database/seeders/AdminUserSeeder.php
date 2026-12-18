<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@sempoafonem.test'],
            [
                'name' => 'Tim Penyeleksi Sempoa Fonem',
                'password' => Hash::make((string) config('app.admin_seed_password', 'password')),
            ]
        );
    }
}
