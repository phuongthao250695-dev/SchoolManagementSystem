---
paths:
  - "app/Events/**/*.php"
  - "app/Listeners/**/*.php"
  - "app/Mail/**/*.php"
  - "resources/views/emails/**/*.blade.php"
---

# Rule: Events, Listeners và Mail

File mẫu: `app/Events/UserRegistered.php` → `app/Listeners/SendWelcomeEmail.php` → `app/Mail/WelcomeMail.php` → `resources/views/emails/welcome_email_registered.blade.php`.
Lịch sử lỗi liên quan: `docs/welcome-email-duplicate-fix.md`.

## Event

- Namespace `App\Events`. Tên = `<Model><ĐộngTừQuáKhứ>` (`UserRegistered`).
- Payload truyền qua constructor property promotion, dạng `public`:

```php
public function __construct(
    public User $user,
    public string $password
) {}
```

- Dùng trait theo stub `make:event` (`Dispatchable`, `InteractsWithSockets`, `SerializesModels`). Event hiện tại **không** implement `ShouldBroadcast`; method `broadcastOn()` chỉ là stub, giữ nguyên.
- Dispatch bằng helper `event(new UserRegistered($user, $password));`.
- **Transaction**: dispatch **sau** `DB::commit()`, không đặt trong khối transaction. Nếu đặt trong transaction, listener sẽ gửi mail ngay cả khi sau đó bị rollback. Mẫu: `UserController::store()`.
- Dùng Event cho side effect tách rời (gửi mail, thông báo) khi lỗi của side effect không được làm hỏng request chính.
- Không dùng Event cho logic bắt buộc phải thành công trong cùng request hoặc transaction. Logic đó viết trực tiếp trong Controller/Model.
- Trước khi tạo Event mới, kiểm tra Event có sẵn: `php artisan event:list`.
- Lỗi hiện tại (chưa sửa): `AuthService::register()` gọi `new UserRegistered($user)` thiếu `$password`, gây `ArgumentCountError` và làm 3 test trong `RegisterTest` fail. Không tự sửa khi chưa được yêu cầu.

## Listener

- Namespace `App\Listeners`. Tên là cụm động từ mô tả hành động (`SendWelcomeEmail`).
- **Đăng ký tự động qua event discovery**, dựa vào type-hint của `handle(UserRegistered $event)`.
  - **Tuyệt đối không** đăng ký thêm bằng `Event::listen()` trong Provider, vì listener sẽ chạy 2 lần (đã từng gây gửi 2 email và lỗi Mailtrap `550`).
  - Kiểm tra: `php artisan event:list --event="App\Events\UserRegistered"` phải chỉ có 1 dòng `SendWelcomeEmail@handle`.
  - Nếu đã chạy `event:cache` thì phải `php artisan optimize:clear` sau khi đổi listener.
- Dependency Injection: có thể inject qua constructor (container tự resolve). Hiện chưa có listener nào dùng.
- Queue: listener hiện chạy đồng bộ (không `ShouldQueue`). `QUEUE_CONNECTION=database` đã có nhưng **không tự thêm `ShouldQueue`** khi chưa được yêu cầu (khi đó cần `queue:work`).
- Exception: bắt `\Throwable` ngay trong listener, ghi `Log::error()` kèm context và **không ném lại**:

```php
try {
    Mail::to($user->email)->send(new WelcomeMail($user, $event->password));
    Log::info('Welcome email sent successfully', ['user_id' => $user->id, 'email' => $user->email]);
} catch (\Throwable $e) {
    Log::error('Failed to send welcome email', [
        'user_id' => $user->id,
        'email' => $user->email,
        'exception' => $e::class,
        'error' => $e->getMessage(),
    ]);
}
```

- Docblock của `SendWelcomeEmail` còn ghi "type-hint Registered", nhưng thực tế là `UserRegistered` (comment cũ, không tự sửa).

## Mail

- Namespace `App\Mail`, tên `<Mục đích>Mail` (`WelcomeMail`). Dùng `Envelope(subject: ...)` và `Content(view: 'emails.<snake_case>')`.
- Dữ liệu cho view truyền qua property `public` của constructor; view dùng trực tiếp `{{ $user->name }}`.
- View email đặt trong `resources/views/emails/`, tên file snake_case, HTML đơn giản (không dùng layout admin).

## Test

- `Mail::fake()` + `Mail::assertSent(WelcomeMail::class, 1)`.
- Giả lập lỗi SMTP: `Mail::shouldReceive('to')->andThrow(...)`, rồi kiểm tra log bằng `Log::spy()` + `Log::shouldHaveReceived('error')`.
- Mẫu: `tests/Feature/Auth/RegisterTest.php`.
