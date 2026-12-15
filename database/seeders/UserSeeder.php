<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Normal User Account
        $user = User::firstOrNew([
            'email' => 'user@gmail.com'
        ]);

        $user->name = 'Test User';
        $user->password = Hash::make('user123');
        $user->role = 'user';
        $user->email_verified_at = now();
        $user->save();

        // Admin Account
        $admin = User::firstOrNew([
            'email' => 'khanthtalju2004@gmail.com'
        ]);

        $admin->name = 'Min Khant Zaw';
        $admin->password = Hash::make('admin123');
        $admin->role = 'admin';
        $admin->email_verified_at = now();
        $admin->save();

         // Admin Account
        $admin = User::firstOrNew([
            'email' => 'admin@gmail.com'
        ]);

        $admin->name = 'Test Admin';
        $admin->password = Hash::make('admin123');
        $admin->role = 'admin';
        $admin->email_verified_at = now();
        $admin->save();
    }
}
