<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Username;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $username = Username::normalize(env('INITIAL_ADMIN_USERNAME', 'admin'));
        if (User::where('role', 'admin')->where('is_active', true)->exists()) {
            return;
        }
        if (User::where('username', $username)->exists()) {
            return;
        }
        $password = env('INITIAL_ADMIN_PASSWORD') ?: Str::password(16, symbols: false);
        User::create(['name' => 'مدير النظام', 'username' => $username, 'role' => 'admin', 'password' => Hash::make($password)]);
        $this->command?->info('Admin username: '.$username);
        $this->command?->info('Initial password: '.$password);
        $this->command?->warn('Save this password; it is only shown when the account is first created.');
    }
}
