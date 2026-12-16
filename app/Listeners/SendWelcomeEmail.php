<?php

namespace App\Listeners;

use App\Mail\WelcomeMail;
use App\Events\UserRegistered;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Gửi Welcome Mail khi có user mới đăng ký.
 *
 * Listener này được Laravel tự động đăng ký (event discovery) nhờ type-hint
 * Registered trong handle(). KHÔNG đăng ký lại bằng Event::listen().
 */
class SendWelcomeEmail
{
    public function handle(UserRegistered $event): void
    {
        // lấy thông tin user đã được đăng ký trong event Registered
        $user = $event->user;

        // Bắt lỗi ngay trong listener: nếu SMTP lỗi thì chỉ ghi log,
        // không làm hỏng request đăng ký (user đã được lưu vào DB và vẫn được đăng nhập).
        try {
            Mail::to($user->email)->send(new WelcomeMail($user, $event->password));

            Log::info('Welcome email sent successfully', [
                'user_id' => $user->id,
                'email' => $user->email,
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to send welcome email', [
                'user_id' => $user->id,
                'email' => $user->email,
                'exception' => $e::class,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
