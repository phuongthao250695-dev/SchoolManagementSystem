---
paths:
  - "app/Helpers/**/*.php"
  - "app/Providers/BladeDirectiveServiceProvider.php"
  - "resources/views/**/*.blade.php"
---

# Rule: Helpers và Blade Directive

## Cơ chế hiện tại

- Toàn bộ project dùng **một file helper duy nhất**: `app/Helpers/CommonHelper.php`.
- File này được load qua `composer.json`:

```json
"autoload": {
    "files": ["app/Helpers/CommonHelper.php"],
    ...
}
```

- Function trong file là global function, gọi được ở mọi nơi: Controller, Model, và trực tiếp trong Blade (`{{ formatDate($user['employment_date']) }}`).
- Thêm function vào file **đã có** thì không cần `composer dump-autoload`. Tạo file helper mới thì phải sửa `composer.json` và dump-autoload, nên **không tạo file helper mới** khi chưa được yêu cầu.

## Về `function_exit`

- Đã tìm trong `app/`, `bootstrap/`, `config/`, `routes/`, `resources/`, `database/`, `tests/`, `lang/`: **không có function nào tên `function_exit`**.
- Thứ thực sự tồn tại là guard dùng hàm built-in của PHP **`function_exists()`**, bọc quanh mỗi helper:

```php
if (!function_exists('formatDate')) {
    function formatDate($date, string $format = 'd/m/Y'): string
    {
        return $date ? Carbon::parse($date)->format($format) : '—';
    }
}
```

- Mục đích: tránh lỗi "Cannot redeclare function" nếu file bị load nhiều lần hoặc một package đã định nghĩa function cùng tên. Phạm vi: toàn cục, áp dụng cho mọi helper trong file.
- **Không thay đổi guard này.** Mọi helper mới bắt buộc bọc theo đúng cấu trúc trên.

## Helper hiện có (kiểm tra trước khi tạo mới)

| Function | Mục đích | Nơi dùng |
|---|---|---|
| `userRoleLabel($role): string` | Lấy label từ giá trị role thô (array từ Query Builder), dựa vào `UserRole::tryFrom()` | `users/partials/user-list.blade.php` |
| `formatDate($date, string $format = 'd/m/Y'): string` | Format ngày để hiển thị, trả `'—'` khi rỗng | `users/partials/user-list.blade.php` |

## Quy tắc tạo helper mới

1. Đọc `app/Helpers/CommonHelper.php` và tìm function tương tự (`grep -rn "function_exists" app/Helpers`). Không tạo function trùng tên hoặc trùng chức năng.
2. Chỉ tạo helper khi logic được dùng ở **từ 2 nơi trở lên** hoặc cần gọi trong Blade. Logic chỉ dùng 1 nơi thì viết tại chỗ.
3. Logic gắn với Enum thì ưu tiên viết method trong Enum (`label()`). Logic gắn với Model thì viết method trong Model. Helper chỉ dùng cho tiện ích chung.
4. Thêm vào cuối `CommonHelper.php`, bọc `if (!function_exists('...'))`. Tên camelCase, có type cho tham số (khi phù hợp) và return type.
5. Helper dùng trong Blade phải trả về `string` đã sẵn sàng hiển thị (Blade `{{ }}` sẽ tự escape).

## Blade Directive

- Directive dùng chung được đăng ký trong `app/Providers/BladeDirectiveServiceProvider.php` (đã có trong `bootstrap/providers.php`).
- Hiện có `@digitsOnly` / `@digitsOnly(11)`: sinh attribute `inputmode="numeric" pattern="[0-9]*" oninput=... maxlength=...` cho `<input type="text">` chỉ nhận chữ số (vd field `phone` trong `users/edit.blade.php`).
- Dùng directive khi cần **sinh HTML/attribute lặp lại**. Dùng helper khi cần **giá trị**.
- Sau khi thêm/sửa directive phải chạy `php artisan view:clear`.
