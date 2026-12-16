---
paths:
  - "routes/**/*.php"
---

# Rule: Routes

File: `routes/web.php` (toàn bộ route web) và `routes/console.php` (chỉ có lệnh mặc định `inspire`). **Không có `routes/api.php`.**

## Nhóm middleware

```php
Route::middleware('guest')->group(...);            // login, register
Route::middleware('auth')->group(function () {
    // logout, dashboard
    Route::middleware('role:admin')->group(...);   // các module quản trị (users)
});
```

- Màn hình quản trị mới đặt **bên trong** nhóm `role:admin`.
- Mỗi nhóm có comment block tiếng Việt mô tả mục đích. Giữ format này khi thêm nhóm mới.

## Quy ước đặt route cho module (theo module Users)

| Hành động | Định nghĩa |
|---|---|
| Danh sách | `Route::any('users', [UserController::class, 'index'])->name('users');` |
| Tìm kiếm AJAX | `Route::post('users/search', ...)->name('users/search');` |
| Form thêm | `Route::get('users/create', ...)->name('users/create');` |
| Lưu | `Route::post('users/store', ...)->name('users/store');` |
| Form sửa | `Route::match(['get', 'post'], 'users/edit', ...)->name('users/edit');` (POST từ nút Edit, GET khi validate lỗi redirect về) |
| Cập nhật | `Route::post('users/update', ...)->name('users/update');` |

- **URI và route name giống nhau**, dạng `<module>/<action>` (dấu `/`, không dùng dấu `.`). Route danh sách dùng tên module.
- ID truyền qua input `id` (hidden field hoặc query string `route('users/edit', ['id' => $id])`). **Không dùng** route parameter `{user}`, route model binding, `Route::resource`, hay `PUT`/`PATCH`/`DELETE`.
- Route mới của một module phải theo đúng bảng trên. Kiểm tra trùng tên bằng `php artisan route:list --path=<module>`.
- Menu sidebar dùng `request()->routeIs('users', 'users/create', 'users/edit')` để active. Thêm route mới thì cập nhật cả chỗ này (`resources/views/components/navbar.blade.php`).

## Xử lý chung (`bootstrap/app.php`)

- Gọi route bằng sai HTTP method (405): web thì redirect `dashboard` kèm flash `error`, JSON thì trả 405.
- Health check `/up`.

## Ghi nhận (không tự sửa, không làm theo)

- `/test-mail` là route debug **public**, gửi mail tới một địa chỉ cố định. Không tạo thêm route debug kiểu này.
- `->name('admin.')` và route `admin.dashboard` đã bị comment, nhưng vẫn được tham chiếu ở `resources/views/layouts/app.blade.php` (link "Admin") và `tests/Feature/Auth/AccessControlTest.php`, gây lỗi `Route [admin.dashboard] not defined`.
- Import `use Illuminate\Support\Facades\Mail;` nằm trong `web.php` chỉ để phục vụ route debug.
