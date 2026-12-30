---
paths:
  - "app/Services/AuthService.php"
  - "app/Http/Controllers/Auth/**/*.php"
  - "app/Http/Requests/Auth/**/*.php"
  - "app/Http/Middleware/**/*.php"
  - "bootstrap/app.php"
  - "resources/views/auth/**/*.blade.php"
---

# Rule: Authentication và Authorization

Tài liệu gốc: `docs/authentication-changes.md` (một số chi tiết đã cũ; nếu khác với code thì code và rule này là nguồn đúng).

## Authentication (session guard `web`)

- Luồng: `LoginRequest` / `RegisterRequest` → `LoginController` / `RegisterController` → `AuthService`.
- Đăng nhập dùng `Auth::attempt($credentials, $remember)`. Không tự so sánh password.
- Dùng **một thông báo chung** `__('auth.failed')` cho cả trường hợp sai email lẫn sai password.
- Rate limit: sai 5 lần thì khóa 60 giây, theo key `lower(trim(email)) . '|' . ip` đã transliterate. Khi bị khóa thì bắn event `Lockout` và ném `ValidationException` status 429 với `__('auth.throttle')`.
- Đăng xuất: `Auth::guard('web')->logout()`, `session()->invalidate()`, `session()->regenerateToken()`, và **bắt buộc dùng POST + `@csrf`** (không dùng link GET).
- Password: cast `'password' => 'hashed'` tự hash. Rule độ mạnh dùng chung là `Password::defaults()` = tối thiểu 8 ký tự, có chữ và số (`AppServiceProvider::boot()`).
- Redirect (`bootstrap/app.php`): khách vào trang cần đăng nhập thì về `route('login')` (JSON trả 401). User đã đăng nhập vào `/login` thì về `route('dashboard')`.
- Sau login dùng `redirect()->intended(route('dashboard'))`.
- Ghi nhận: `$request->session()->regenerate()` đang **bị comment** trong `LoginController::store()` và `RegisterController::store()` (docs nói có chống Session Fixation). Không tự bật lại khi chưa được yêu cầu, chỉ báo cáo nếu liên quan.

## Đăng ký (đang tắt)

- 2 route `register` đang **bị comment** trong `routes/web.php`, nên `/register` trả 404. Không tự mở lại.
- Controller, Request, view `auth/register.blade.php` và `AuthService::register()` được giữ nguyên để mở lại khi cần.
- `RegisterTest` tự skip khi không có route `register`.

## Authorization

- Project chỉ dùng **role middleware**. Không có Policy, Gate, hay package phân quyền. Không tự thêm.
- Middleware `EnsureUserHasRole`, alias `role` (đăng ký trong `bootstrap/app.php`):
  - Một role: `->middleware('role:admin')`. Nhiều role: `->middleware('role:admin,staff')`.
  - Luôn đặt **sau** `auth`.
  - Role phải tồn tại trong `UserRole`, nếu không `UserRole::from()` sẽ ném `ValueError`. Thêm role mới bằng cách thêm `case` trong enum.
- **Khi thiếu quyền: redirect về `route('dashboard')`.** Đây là hành vi hiện tại và được người dùng xác nhận là đúng (2026-12-16).
  - Dòng `abort_unless(..., 403)` đang comment, giữ nguyên.
  - `docs/authentication-changes.md` (kỳ vọng 403) là thông tin cũ. `AccessControlTest` đã kiểm tra đúng hành vi redirect.
- Kiểm tra quyền trong code hoặc Blade: `$user->isAdmin()`, `$user->hasRole(UserRole::Admin)`. Hai method này có `#[\NoDiscard]`, nên kết quả bắt buộc phải được dùng.
- FormRequest `authorize()` trả `true`, vì phân quyền đã nằm ở route.

## Bảo mật bắt buộc

- `role` không có trong Fillable. User tự đăng ký luôn có role `user`. Chỉ admin hoặc seeder gán role (`forceFill`).
- Tài khoản admin tạo bằng `AdminUserSeeder`, đọc từ `config('auth.admin')` (`ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`). Không gọi `env()` ngoài `config/`.
- Không hard-code thông tin đăng nhập trong code hoặc test.

## View auth

- `resources/views/auth/login.blade.php` dùng `@extends('layouts.login')`, CSS ở `public/css/login.css`.
- `register.blade.php` (đang tắt) vẫn dùng `@extends('layouts.app')`.
