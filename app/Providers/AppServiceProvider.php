<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // KHÔNG đăng ký Event::listen(Registered::class, SendWelcomeEmail::class) ở đây.
        // Laravel 11+ tự động "discover" mọi listener trong app/Listeners dựa vào
        // type-hint của method handle(Registered $event). Nếu đăng ký thủ công thêm lần nữa,
        // listener sẽ chạy 2 lần => gửi 2 email => Mailtrap báo lỗi 550 Too many emails per second.
        // Xem chi tiết: docs/welcome-email-duplicate-fix.md
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Quy tắc password dùng chung cho cả app (đăng ký, đổi mật khẩu...).
        // Muốn thay đổi độ mạnh password chỉ cần sửa 1 chỗ này.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());
    }
}
