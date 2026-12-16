---
paths:
  - "tests/**/*.php"
  - "phpunit.xml"
---

# Rule: Testing

## Môi trường

- **PHPUnit 12** dạng class (không dùng Pest). Có 2 suite: `tests/Unit`, `tests/Feature`.
- `phpunit.xml` dùng SQLite `:memory:`, mail `array`, queue `sync`, session/cache `array`, `BCRYPT_ROUNDS=4`, nên chạy test không ảnh hưởng database thật.
- Chạy:
  - `php artisan test`
  - `php artisan test --filter=RegisterTest`
  - `php artisan test tests/Feature/Auth/LoginTest.php`
  - (`composer test` chạy thêm `config:clear`)

## Convention (mẫu: `tests/Feature/Auth/*.php`)

- Folder theo module: `tests/Feature/<Module>/<Chức năng>Test.php` (`Auth/LoginTest.php`).
- Namespace `Tests\Feature\<Module>`, kế thừa `Tests\TestCase`, `use RefreshDatabase;`.
- Tên method: `test_snake_case_mo_ta_hanh_vi(): void` (tiếng Anh), vd `test_user_cannot_login_with_wrong_password`.
- Nhóm test bằng comment tiếng Việt (`// ---- Authorization: bạn được làm gì? ----`).
- Tạo dữ liệu: `User::factory()->create()`, `User::factory()->admin()->create()`. Không tạo factory mới khi chưa được yêu cầu.
- HTTP: `$this->actingAs($user)->get(route('...'))`. Dùng `getJson`/`postJson` để kiểm tra 401/422.
- Assert hay dùng: `assertRedirect(route(...))`, `assertSessionHasErrors('email')`, `assertAuthenticated()`, `assertGuest()`, `assertDatabaseHas(...)`.
- Fake/spy: `Mail::fake()`, `Mail::assertSent(WelcomeMail::class, 1)`, `Log::spy()`, `Mail::shouldReceive('to')->andThrow(...)`.

## Trạng thái nền (chạy ngày 2026-12-16)

29 test: **23 pass, 6 fail**. Đây là lỗi có sẵn, không phải do thay đổi mới:

| Test | Nguyên nhân |
|---|---|
| `RegisterTest` (3 test liên quan đến đăng ký thành công / email) | `AuthService::register()` gọi `new UserRegistered($user)` thiếu `$password` |
| `AccessControlTest` (3 test admin area) | Route `admin.dashboard` đã bị xóa. Kỳ vọng 403 cũng đã cũ, vì hành vi đúng là redirect `dashboard` (xem `authentication-authorization.md`) |

- Sau khi sửa code: chạy test của module liên quan và so sánh với bảng trên. Báo cáo rõ test nào fail từ trước, test nào fail mới.
- Không sửa hoặc xóa test cũ để "cho pass" khi chưa được yêu cầu.
- Module Users chưa có test. Khi người dùng yêu cầu viết test thì đặt trong `tests/Feature/Users/`.
