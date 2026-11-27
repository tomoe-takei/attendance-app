<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class TestUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'user1@example.com'],
            [
                'user_name' => 'ユーザー1（一般）',
                'password' => Hash::make('password'),
                'role' => 'user',
                'admin_status' => false,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'user2@example.com'],
            [
                'user_name' => 'ユーザー2（一般）',
                'password' => Hash::make('password'),
                'admin_status' => false,
                'email_verified_at' => now(),
            ]
        );
        User::updateOrCreate(
            ['email' => 'user3@example.com'],
            [
                'user_name' => 'ユーザー3（管理者）',
                'password' => Hash::make('password'),
                'admin_status' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
