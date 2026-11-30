<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DefaultUserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'user@demo.com'],
            [
                'name' => 'user',
                'password' => Hash::make('12345678'),
                'email_verified_at' => now(),
                'is_admin' => false,
                'balance' => '0.00',
            ],
        );
    }
}
