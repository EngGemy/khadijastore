<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Creates (or resets) the dashboard admin login.
 *
 *   php artisan db:seed --class=AdminUserSeeder
 *
 * Optional env vars: ADMIN_EMAIL, ADMIN_PASSWORD.
 * If ADMIN_PASSWORD is not set, a random one is generated and printed once.
 * Re-running with an existing email keeps its password unless ADMIN_PASSWORD is set.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@sanad.local');
        $password = env('ADMIN_PASSWORD');
        $existing = User::where('email', $email)->first();

        if ($existing && ! $password) {
            $this->command->info("الحساب موجود بالفعل: {$email} (الباسورد ما اتغيرش، حط ADMIN_PASSWORD عشان تغيره)");

            return;
        }

        $password ??= Str::password(16);

        // Password is hashed by the User model cast — pass plaintext here.
        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'مدير سند',
                'password' => $password,
                'is_active' => true,
                'role' => 'admin',
            ]
        );

        $this->command->info('تم');
        $this->command->line("الإيميل: {$email}");
        $this->command->line("الباسورد: {$password}");
    }
}
