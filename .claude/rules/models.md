---
paths:
  - "app/Models/**/*.php"
---

# Rule: Models

File mẫu: `app/Models/User.php` (casts, enum, query method), `app/Models/Teacher.php` (insert/update theo `user_id`), `app/Models/SearchHistory.php` (model đơn giản).

## Đặt tên và mapping

- Tên PascalCase số ít. Table theo mặc định của Laravel (`User` → `users`, `SearchHistory` → `search_histories`). Không khai báo `$table` và `$primaryKey` (PK `id`, có timestamps).
- Không đổi tên Model hoặc table mapping.
- `Category`, `Product` là class rỗng, không có bảng. Không dùng làm mẫu.

## Mass assignment

- `User` dùng attribute của Laravel 13: `#[Fillable(['name', 'email', 'password'])]`, `#[Hidden(['password', 'remember_token'])]`.
- `Teacher`, `SearchHistory` dùng `protected $fillable = [...]`.
- Model mới: theo kiểu của Model gần nhất. Không dùng `$guarded`.
- **`role` cố ý không nằm trong Fillable** (chống tự nâng quyền khi đăng ký). Không thêm vào.
  - Muốn ghi các cột ngoài Fillable thì dùng `forceFill([...])->save()` (mẫu: `database/seeders/AdminUserSeeder.php`).
  - Lỗi hiện tại: `User::insert()` và `User::updateUser()` truyền `role`/`status` vào `create()`/`update()`. Hai cột này không có trong Fillable nên **bị bỏ qua âm thầm** (project không bật `preventSilentlyDiscardingAttributes`). Không tự sửa, chỉ báo cáo.

## Casts và giá trị mặc định

```php
#[\Override]
protected function casts(): array
{
    return [
        'password' => 'hashed',      // tự hash khi lưu, KHÔNG gọi Hash::make()
        'role' => UserRole::class,   // enum cast
        'status' => 'boolean',       // 0 = active, 1 = inactive (UserStatus)
    ];
}

protected $attributes = ['role' => 'user'];   // khớp default trong migration
```

## Query convention (pattern chính của module CRUD)

Logic đọc/ghi viết thành **instance method** của Model. Controller gọi qua `$this->users->method()` hoặc `(new Teacher())->method()`.

- **Base query** dùng chung (protected): `DB::table('users as u')->leftJoin('teachers as t', 'u.id', '=', 't.user_id')`, select **cột cụ thể** với alias (`'t.id as teacher_id'`). Xem `User::listUserQuery()`.
- **Điều kiện lọc** (`whereConditions($query, array $params)`): mỗi field kiểm tra `isset($params['x']) && is_string($params['x']) && $params['x'] !== ''`. Chuỗi dùng `like '%...%'`, ngày dùng `whereDate`, enum/int dùng so sánh bằng.
- **Sort** (`sortConditions`): chỉ nhận cột đã qua whitelist ở Controller, `reorder()`, đưa NULL xuống cuối (`orderByRaw(wrap(col) . ' IS NULL')`), rồi thêm `orderBy('u.id')` để sort ổn định.
- **Phân trang**: `$query->paginate($perPage)->through(fn ($item) => (array) $item)`.
- **Chi tiết**: trả `array`, và `[]` nếu không tìm thấy (`getUserDetail()`).
- **Ghi**: dùng Eloquent `Model::create([...])` / `$model->update([...])`. Kiểm tra enum bằng `tryFrom()` trước, trả về `false` nếu dữ liệu không hợp lệ hoặc không tìm thấy bản ghi. Controller biến `false` thành exception để rollback.
- Các bản ghi hiện tại được lọc theo `u.status = 0` (active) trong cả list lẫn detail.

## Relationships

- Đang khai báo nhưng **không được gọi ở đâu và đều lỗi type**:
  - `User::teacher(): bool` trả về `hasOne`, sai return type.
  - `Teacher::user(): BelongsTo` thiếu `use Illuminate\Database\Eloquent\Relations\BelongsTo;`.
- Không dùng 2 relationship này khi chưa sửa. Nếu cần dùng, báo người dùng trước.
- Relationship mới phải import đúng class `Illuminate\Database\Eloquent\Relations\...` và khai báo đúng return type. Khi đọc danh sách qua relationship thì eager load bằng `with()`.

## Không có trong project (không tự thêm)

Scope, Accessor/Mutator (`Attribute`), SoftDeletes, Model Events/Observer. Project chưa có chức năng xóa. Trạng thái `users.status` được dùng thay cho việc xóa bản ghi.

## Ghi nhận lỗi khác (không tự sửa)

- `User::getUser()` query bảng `'user'` (sai, phải là `users`). Method này không được gọi ở đâu.
- `User::insert(): array` trả về `false` khi role sai, nên sẽ gây `TypeError` vì return type là `array`.
- `Teacher::insert()` sinh `teacher_code = '00' . (max(id) + 1)` và truy cập `$params['date_of_birth']`... mà không có `?? null`.
- Các method `getListUser()`, `searchListUser()` cũ không còn được Controller gọi.
