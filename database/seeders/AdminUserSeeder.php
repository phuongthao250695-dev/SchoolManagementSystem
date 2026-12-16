<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Tạo (hoặc cập nhật) tài khoản admin từ ADMIN_EMAIL / ADMIN_PASSWORD trong .env.
     */
    public function run(): void
    {
        $config = config('auth.admin');

        if (blank($config['email']) || blank($config['password'])) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD chưa được cấu hình trong .env, bỏ qua tạo admin.');

            return;
        }

        $admin = User::firstOrNew(['email' => $config['email']]);

        // forceFill vì "role" cố ý không nằm trong Fillable.
        $admin->forceFill([
            'name' => $config['name'],
            'password' => $config['password'],
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ])->save();

        $this->command?->info("Admin account ready: {$admin->email}");
    }
}
