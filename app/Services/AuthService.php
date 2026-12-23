<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\User;
use App\Events\UserRegistered;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Chứa logic nghiệp vụ của Authentication.
 *
 * Controller chỉ lo phần HTTP (nhận request, session, redirect),
 * còn Service lo "làm gì": tạo user, kiểm tra đăng nhập, chống brute-force.
 * Nhờ vậy sau này làm thêm API (Sanctum) có thể tái sử dụng Service này.
 */
class AuthService
{
    /** Số lần đăng nhập sai tối đa trước khi bị khóa tạm thời. */
    private const int MAX_LOGIN_ATTEMPTS = 5;

    /** Thời gian khóa (giây). */
    private const int LOCKOUT_SECONDS = 60;

    /**
     * Tạo tài khoản mới và đăng nhập luôn.
     *
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function register(array $data): User
    {
        // Không cần Hash::make(): cast 'password' => 'hashed' trong Model tự hash khi lưu.
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        event(new UserRegistered($user, $data['password']));

        // Gửi email trực tiếp
        // try {
        //     Mail::to($user->email)->send(
        //         new WelcomeMail($user)
        //     );

        //     Log::info('Welcome email sent successfully', [
        //         'user_id' => $user->id,
        //         'email' => $user->email,
        //     ]);

        // } catch (\Throwable $e) {
        //     Log::error('Failed to send welcome email', [
        //         'user_id' => $user->id,
        //         'email' => $user->email,
        //         'error' => $e->getMessage(),
        //     ]);
        // }


        Auth::login($user);

        return $user;
    }

    /**
     * Thử đăng nhập bằng email/password.
     *
     * @param  array{email: string, password: string}  $credentials
     *
     * @throws ValidationException
     */
    public function login(array $credentials, bool $remember, string $ip): void
    {
        $throttleKey = $this->throttleKey($credentials['email'], $ip);

        // kiểm tra xem người dùng có vượt quá số lần đăng nhập cho phép hay chưa.
        $this->ensureIsNotRateLimited($throttleKey);

        // Auth::attempt() tự tìm user theo email và so sánh password đã hash.
        // Chỉ cho đăng nhập khi users.status = active (user inactive bị từ chối như sai thông tin đăng nhập).
        $credentials['status'] = UserStatus::active->value;

        if (! Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

            // Dùng chung 1 thông báo cho "email không tồn tại" và "sai password"
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(string $throttleKey): void
    {   
        // kiểm tra xem người dùng có vượt quá số lần đăng nhập cho phép hay chưa.
        // $throttleKey: Key định danh người đăng nhập
        // self::MAX_LOGIN_ATTEMPTS :Số lần đăng nhập tối đa cho phép
        if (! RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            return;
        }

        event(new Lockout(request()));

        // Tính thời gian còn lại trước khi được thử đăng nhập lại.
        $seconds = RateLimiter::availableIn($throttleKey);

        // Ném ra lỗi validation với HTTP status 429.
        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ])->status(429);
    }


    private function throttleKey(string $email, string $ip): string
    {
        // Loại bỏ khoảng trắng đầu và cuối email
        $email = trim($email);

        // Chuyển email thành chữ thường
        $email = Str::lower($email);

        // Ghép email với địa chỉ IP
        $key = $email . '|' . $ip;

        // Chuẩn hóa chuỗi về dạng ASCII
        $key = Str::transliterate($key); // nguyễn@gmail.com -> nguyen@gmail.com

        return $key;

    }
}
