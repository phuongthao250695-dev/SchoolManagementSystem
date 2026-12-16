---
paths:
  - "app/Enums/**/*.php"
---

# Rule: Enums

## Hiện trạng (đã khảo sát)

| File | Kiểu | Case | Column thực tế |
|---|---|---|---|
| `app/Enums/UserRole.php` | `enum UserRole: string` | PascalCase: `User = 'user'`, `Admin = 'admin'` | `users.role` (string 20) |
| `app/Enums/UserStatus.php` | `enum UserStatus: int` | lowercase: `active = 0`, `inactive = 1` | `users.status` (boolean, 0 = active) |
| `app/Enums/UserGender.php` | `enum UserGender: string` | lowercase: `male`, `female` | `teachers.gender` (string 10) |

- Namespace: `App\Enums`. Mỗi enum nằm trong 1 file `app/Enums/<EnumName>.php`.
- Tất cả đều là **Backed Enum** và có method `label(): string` dùng `match ($this)` để lấy tên hiển thị (tiếng Anh). Project không dùng Pure Enum.

## Quy tắc đặt tên (yêu cầu bắt buộc của người dùng, áp dụng cho enum MỚI)

- Tên Enum = **tên class Model (số ít, không phải tên bảng) + tên column (PascalCase)**.
  - Bảng `users` → Model `User` → column `status` → `UserStatus`.
  - Bảng `teachers` → Model `Teacher` → column `gender` → `TeacherGender`.
- `UserRole`, `UserStatus` đã đúng quy tắc. `UserGender` **chưa đúng** (column thuộc Model `Teacher`). **Không đổi tên file này**, người dùng sẽ tự sửa.
- Tên case (quyết định của người dùng 2026-12-16): enum mới dùng **PascalCase** (`case Active = 0;`). Enum cũ có case lowercase thì giữ nguyên, và khi tham chiếu phải dùng đúng tên case thực tế (`UserStatus::active`, `UserGender::male`).
- Value: theo kiểu column. Column string thì dùng `: string` với value chữ thường (`'admin'`). Column int/boolean thì dùng `: int`.
- Trước khi tạo enum mới phải kiểm tra enum tương đương. Ví dụ cần gender cho Teacher thì dùng `UserGender` có sẵn, không tạo `TeacherGender` song song.

## Mẫu enum mới

```php
<?php

namespace App\Enums;

enum TeacherContractType: string
{
    case FullTime = 'full_time';
    case PartTime = 'part_time';

    /**
     * Tên hiển thị trên giao diện (tách khỏi giá trị lưu trong database).
     */
    public function label(): string
    {
        return match ($this) {
            self::FullTime => 'Full-time',
            self::PartTime => 'Part-time',
        };
    }
}
```

## Cách sử dụng

- **Model cast**: `'role' => UserRole::class` trong `User::casts()`. Riêng `status` đang cast `'boolean'`, không phải enum, nên không tự đổi.
- **Validation**: `Rule::enum(UserRole::class)` (xem `app/Http/Requests/Users/UpdateUserRequest.php`). Lưu ý `CreateUserRequest` chỉ có `'role' => ['required']`, nhưng code mới nên dùng `Rule::enum`.
- **Kiểm tra trong Model trước khi ghi**: dùng `UserRole::tryFrom($value)`, trả về `false` nếu không hợp lệ (xem `User::insert()`, `User::updateUser()`).
- **Giá trị bắt buộc phải hợp lệ**: dùng `UserRole::from(...)`, sẽ ném `ValueError` nếu sai (xem `EnsureUserHasRole`).
- **So sánh**: `$this->role === UserRole::Admin` (xem `User::hasRole()`).
- **Lấy value / label**: `$enum->value`, `$enum->label()`. Dữ liệu từ Query Builder (array) là **giá trị thô**, chưa phải enum, nên dùng `tryFrom()` hoặc helper `userRoleLabel()`.
- **Blade** (xem `resources/views/users/edit.blade.php`):

```blade
@foreach (\App\Enums\UserRole::cases() as $roleEnum)
    <option value="{{ $roleEnum->value }}" @selected(old('role', $role ?? '') === $roleEnum->value)>{{ $roleEnum->label() }}</option>
@endforeach

{{-- Enum int: ép về string để so sánh với old() --}}
@selected((string) old('status', $status ?? '') === (string) $statusEnum->value)
```

- Không hard-code danh sách option trong Blade. `users/index.blade.php` đang hard-code Active/Inactive, đây là code cũ, không làm theo.
