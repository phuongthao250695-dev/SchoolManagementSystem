---
paths:
  - "app/Services/**/*.php"
---

# Rule: Services

File mẫu duy nhất: `app/Services/AuthService.php`.

## Quyết định áp dụng (người dùng chốt 2026-12-16)

- **Module CRUD mới theo pattern module Users**: query và ghi dữ liệu là instance method của Model, transaction đặt ở Controller (xem `controllers.md`, `models.md`). **Không tạo Service** cho CRUD thông thường.
- Chỉ tạo Service khi có một trong các điều kiện:
  - Người dùng yêu cầu rõ ràng.
  - Logic nghiệp vụ phức tạp, nhiều bước (rate limit, tính toán, phối hợp nhiều Model ngoài CRUD đơn thuần).
  - Cùng logic đó được dùng lại bởi nhiều Controller (vd Web và API sau này).
- Không tạo Service chỉ để bọc một câu query hoặc một lệnh `create()`.

## Cách viết Service (theo `AuthService`)

- Namespace `App\Services`, đặt **phẳng** trong `app/Services/` (hiện chưa có subfolder theo module). Tên `<Module/Nghiệp vụ>Service`.
- Docblock class bằng tiếng Việt, ghi rõ trách nhiệm. Service xử lý "làm gì", Controller xử lý HTTP (request, session, redirect).
- Controller khởi tạo bằng `new` trong constructor: `$this->authService = new AuthService();`. Không đăng ký vào container.
- Hằng số cấu hình dùng typed constant: `private const int MAX_LOGIN_ATTEMPTS = 5;`.
- Tham số là array đã validate, khai báo shape bằng PHPDoc: `@param array{name: string, email: string, password: string} $data`.
- Lỗi hiển thị cho người dùng: ném `ValidationException::withMessages(['email' => __('auth.failed')])`. Laravel tự redirect về form kèm lỗi (hoặc trả 422 JSON). Có thể đổi status bằng `->status(429)`.
- Tách bước phụ thành `private` method (`ensureIsNotRateLimited()`, `throttleKey()`).

## Transaction, nhiều Model và Event

- Nếu Service phối hợp ghi nhiều Model thì Service tự quản lý `DB::beginTransaction()` / `commit()` / `rollBack()` theo mẫu trong `controllers.md`. Controller không mở transaction lồng.
- Dispatch Event **sau** commit (xem `events-listeners.md`).
- Gọi Model theo pattern hiện có (instance method của Model), không viết lại query đã có.

## Lưu ý về code hiện tại (không tự sửa)

- `AuthService::register()` gọi `event(new UserRegistered($user))` thiếu tham số `$password`, nên đang lỗi (`ArgumentCountError`).
- Comment trong `docs/authentication-changes.md` nói throttle key dùng pipe operator `|>`, nhưng code hiện tại viết tuần tự từng bước. Code là nguồn đúng.
