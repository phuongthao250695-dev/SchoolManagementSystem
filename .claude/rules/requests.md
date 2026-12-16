---
paths:
  - "app/Http/Requests/**/*.php"
---

# Rule: Form Requests

File mẫu: `app/Http/Requests/Users/UpdateUserRequest.php` (đầy đủ nhất), `CreateUserRequest.php`, `app/Http/Requests/Auth/RegisterRequest.php`, `LoginRequest.php`.

## Đặt tên và vị trí

- Folder theo module: `app/Http/Requests/<Module>/` (`Users/`, `Auth/`). Namespace `App\Http\Requests\<Module>`.
- Tên CRUD: `<Action><Model số ít>Request` (`CreateUserRequest`, `UpdateUserRequest`). Auth đặt theo hành động: `LoginRequest`, `RegisterRequest`.
- Trước khi tạo: xác định module và Model, đọc Request có sẵn của module, kiểm tra column trong migration.
- Không sửa Request đang được chức năng khác sử dụng. Nếu cần rule khác thì tạo Request mới cho chức năng mới.

## Cấu trúc

```php
class UpdateUserRequest extends FormRequest
{
    /**
     * Quyền đã được kiểm tra ở route (middleware "role:admin").
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', Rule::exists(User::class, 'id')],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique(User::class, 'email')->ignore($this->input('id'))],
            'role' => ['required', Rule::enum(UserRole::class)],
            ...
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['email.unique' => __('custom.email_registered')];
    }
}
```

- `authorize()` luôn `return true` kèm comment, vì phân quyền nằm ở route.
- Rules viết dạng **array** (`['required', 'string', 'max:255']`), không dùng chuỗi `|`.
- Tên field = tên column (snake_case).
- `messages()`: message tùy chỉnh lấy từ `lang/en/custom.php`. Thêm key mới vào file đó, không hard-code. `attributes()` hiện chưa dùng.

## Các rule đang dùng (tái sử dụng khi field tương tự)

| Trường hợp | Rule |
|---|---|
| Email | `'required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')` |
| Unique khi update | `Rule::unique(...)->ignore($this->input('id'))` |
| Khóa tồn tại | `Rule::exists(User::class, 'id')` |
| Enum | `Rule::enum(UserRole::class)` |
| Ngày (datepicker gửi lên `Y-m-d`) | `'date'`, `'after_or_equal:employment_date'` |
| Số điện thoại (đi cùng `@digitsOnly(11)`) | `'nullable', 'digits_between:1,11'` |
| Password | `'required', 'confirmed', Password::defaults()` (rule chung cấu hình ở `AppServiceProvider`) |

## Redirect khi validate lỗi

Màn hình mở bằng POST (vd `users/edit`) phải override để quay lại đúng màn hình, vì mặc định Laravel quay về URL GET trước đó:

```php
protected function getRedirectUrl(): string
{
    return route('users/edit', ['id' => $this->input('id')]);
}
```

## Method bổ trợ

Có thể thêm method lấy dữ liệu đã lọc, vd `LoginRequest::credentials()` trả về `$this->only('email', 'password')`.

## Ghi nhận về code cũ (không tự sửa)

- `CreateUserRequest`: comment của `authorize()` bị copy từ RegisterRequest ("guest"), `role` chỉ có `required`, và thiếu rule cho các field teacher (`date_of_birth`, `gender`, `phone`, `address`).
- Create và Update đang lặp rule, chưa có trait dùng chung. Không refactor khi chưa được yêu cầu.
