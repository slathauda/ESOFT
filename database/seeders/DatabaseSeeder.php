<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create super admin if one doesn't exist yet
        $email = env('SUPER_ADMIN_EMAIL', 'superadmin@q
        mind.online');

        if (! User::where('email', $email)->exists()) {
            User::create([
                'name'     => env('SUPER_ADMIN_NAME', 'Super Admin'),
                'email'    => $email,
                'password' => Hash::make(env('SUPER_ADMIN_PASSWORD', 'password')),
                'role'     => 'super_admin',
            ]);
        }
    }
}
