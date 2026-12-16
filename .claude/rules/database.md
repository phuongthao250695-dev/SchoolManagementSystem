---
paths:
  - "database/**/*.php"
---

# Rule: Database (Migration, Seeder, Factory)

## Quy tắc bắt buộc

- Không tự ý đổi tên table/column, xóa column, hay đổi kiểu dữ liệu.
- Không tạo migration khi chưa cần. Nếu task cần thay đổi schema thì **hỏi người dùng trước**.
- **Không sửa migration đã chạy.** Muốn thay đổi bảng thì tạo migration mới (`add_<column>_to_<table>_table`).
- Không tự chạy `php artisan migrate`, `migrate:fresh`, `db:seed` khi chưa được phép.
- Trước khi viết query: đọc migration và Model để xác nhận column và relationship. Không giả định.
- Không tạo Factory mới khi người dùng chưa yêu cầu.

## Schema hiện tại (theo migration)

| Bảng | Column chính | Ghi chú |
|---|---|---|
| `users` | `id`, `name`, `email` (unique), `email_verified_at`, `password`, `role` string(20) default `'user'` index, `remember_token`, `status` boolean default 0, timestamps | `status`: 0 = active, 1 = inactive (`UserStatus`) |
| `teachers` | `id`, `user_id` (nullable, unique, FK `users` nullOnDelete), `teacher_code` string(20) unique, `full_name`, `date_of_birth`, `gender` string(10), `phone` string(20), `address` text, `employment_date`, `resignation_date`, timestamps | 1-1 với `users`; `full_name` lấy theo `users.name` |
| `search_histories` | `id`, `user_id` unsignedInteger (không có FK), `page`, `search` json, timestamps | Lưu điều kiện tìm kiếm theo user + màn hình |
| `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | mặc định của Laravel | |

## Mẫu migration

- Tên file: `YYYY_MM_DD_HHMMSS_create_<table>_table.php` / `..._add_<column>_to_<table>_table.php` (tạo bằng `php artisan make:migration`).
- Anonymous class `return new class extends Migration`. Viết **cả `up()` và `down()`**. Trong `down()` thì drop index trước rồi mới drop column.
- Comment tiếng Việt giải thích lý do thiết kế (xem `2026_12_11_100000_add_role_to_users_table.php`).
- Giá trị dạng enum: dùng `string` (không dùng `enum` của MySQL). Danh sách giá trị nằm trong PHP Enum.
- Vị trí cột: `->after('...')`.
- Foreign key mới: theo mẫu `teachers.user_id`, tức `foreignId('user_id')->constrained('users')->nullOnDelete()` (thêm `nullable()` / `unique()` theo nghiệp vụ). `search_histories.user_id` không có FK, không làm theo.
- Code phải chạy được trên **SQLite** (môi trường mặc định và môi trường test). Tránh cú pháp chỉ có trên MySQL.

## Seeder và Factory

- `DatabaseSeeder` gọi `AdminUserSeeder`.
- Mẫu seeder: `database/seeders/AdminUserSeeder.php`. Dùng `firstOrNew` + `forceFill` (cho cột ngoài Fillable), đọc `config()` (không gọi `env()`), cảnh báo qua `$this->command?->warn()`.
- Chỉ có `database/factories/UserFactory.php`, có state `admin()`. Factory chỉ phục vụ test (`User::factory()->admin()->create()`).
