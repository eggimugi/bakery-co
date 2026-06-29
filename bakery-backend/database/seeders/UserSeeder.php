<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['email' => 'owner@bakery.test'],
            [
                'name' => 'Owner',
                'email_verified_at' => now(),
                'password' => 'password123',
                'remember_token' => Str::random(10),
            ]
        );

        $owner->assignRole('super_admin');
    }
}
