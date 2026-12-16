---
paths:
  - "app/Http/Controllers/**/*.php"
---

# Rule: Controllers

File mẫu chính: `app/Http/Controllers/Users/UserController.php` (CRUD + AJAX search + phân trang + sort).
Mẫu dùng Service: `app/Http/Controllers/Auth/LoginController.php`, `RegisterController.php`.

## Tổ chức theo module

- Controller đặt trong `app/Http/Controllers/<Module>/`. Module là tên PascalCase số nhiều, suy ra từ Model (`User` → `Users`). Riêng module Auth đặt tên theo nhóm chức năng (`Auth`).
- Namespace `App\Http\Controllers\<Module>`. Class kế thừa `App\Http\Controllers\Controller` (class cha có sẵn trait `Concerns\HandlesPagination`).
- Tên class: `<Model số ít>Controller` (`UserController`), hoặc theo nhóm hành động trong Auth (`LoginController`).
- Trước khi tạo Controller mới:
  1. Tìm Model trong `app/Models`.
  2. Tìm Controller đã có trong folder module.
  3. Xem route của module (`php artisan route:list --path=<module>`).
- Chức năng mới thuộc cùng resource (vd "quản lý trạng thái Users") thì **thêm method vào Controller có sẵn** của module (`Users/UserController`). Chỉ tạo Controller mới **trong cùng folder module** khi chức năng đủ lớn và tách biệt. Nếu chưa rõ thì hỏi người dùng.
- Không di chuyển hoặc đổi tên Controller cũ.

## Tên method (theo code hiện tại)

`index` (danh sách), `search` (AJAX, trả JSON), `create` (form thêm), `store` (lưu), `edit` (form sửa, nhận `id` từ input), `update` (cập nhật), `destroy` (Auth dùng cho logout).

## Dependency

Khởi tạo trong constructor bằng `new`, theo pattern hiện tại (không dùng constructor injection):

```php
protected $users;

public function __construct()
{
    $this->users = new User();
}
```

Model phụ được tạo tại chỗ: `$teacher = new Teacher();`, `$searchHistory = new SearchHistory();`.

## Request và dữ liệu đầu vào

- `store` / `update` type-hint FormRequest (`CreateUserRequest`, `UpdateUserRequest`).
- Lấy dữ liệu: code mới dùng `$request->validated()` (như `update`). `store` hiện dùng `$request->post()`; giữ nguyên, không làm theo.
- Tham số đơn giản thì validate inline: `$request->validate(['id' => 'required|integer']);` (xem `edit`).

## Ghi dữ liệu: transaction và exception

```php
DB::beginTransaction();

try {
    $user = $this->users->updateUser($id, $params);   // Model trả false nếu dữ liệu không hợp lệ

    if ($user === false) {
        throw new InvalidArgumentException('Unable to update user.');
    }

    // ... ghi bảng liên quan (Teacher)

    DB::commit();

    event(new UserRegistered($user, $password));       // nếu có: dispatch SAU commit

    return redirect()->route('users')->with('status', 'User updated successfully.');
} catch (InvalidArgumentException $e) {
    DB::rollBack();
    report($e);

    return redirect()->route('users/edit', ['id' => $id])->withInput()->with('error', $e->getMessage());
} catch (Throwable $e) {
    DB::rollBack();
    report($e);

    return redirect()->route('users/edit', ['id' => $id])->withInput()->with('error', __('custom.error_processing'));
}
```

- Transaction đặt ở **Controller** khi ghi nhiều bảng (quyết định 2026-12-16: module CRUD theo pattern Users).
- Message lỗi nghiệp vụ dùng tiếng Anh (`'Unable to ...'`). Lỗi hệ thống dùng `__('custom.error_processing')`.

## Trả về View

- `return view('users.index', ['search' => $params, 'users' => $users]);`
- Form sửa truyền thẳng array chi tiết: `return view('users.edit', $user);`. Mỗi key sẽ thành biến trong view (`$name`, `$email`...). Không đổi cách truyền dữ liệu này.
- Không tìm thấy bản ghi: `return redirect()->route('users')->with('error', 'User not found.');`

## Trả về JSON (AJAX)

```php
return response()->json([
    'success' => true,
    'total'   => $users->total(),
    'message' => $users->total() === 0 ? 'No users found.' : null,
    'url'     => $users->url(1),                                                   // để JS replaceState
    'html'    => view('users.partials.user-list', ['users' => $users])->render(),
]);

// lỗi
report($e);
return response()->json(['success' => false, 'message' => __('custom.error_processing')], 500);
```

## Danh sách: phân trang, sort, search history

- Khai báo whitelist sort trong Controller: `private const SORTABLE_COLUMNS = ['name' => 'u.name', 'teacher_code' => 't.teacher_code', ...];`.
- Dùng method của trait `HandlesPagination` (`app/Http/Controllers/Concerns/HandlesPagination.php`), không viết lại:

```php
$perPage = $this->resolvePerPage($request);                       // whitelist trong config/pagination.php
$sort = $this->resolveSort($request, self::SORTABLE_COLUMNS);

return $this->users->paginateListUser($params, $perPage, $sort['column'], $sort['direction'])
    ->withPath(route('users'))
    ->appends($this->paginationQuery($params, $perPage) + $this->sortQuery($sort));
```

- Trong `index`: gọi `if ($redirect = $this->redirectIfPageOutOfRange($users)) { return $redirect; }`.
- Điều kiện tìm kiếm được lưu theo user và màn hình trong bảng `search_histories`:
  - `index` đọc bằng `(new SearchHistory())->getSearchConditions(request()->route()->getName())`.
  - `search` lưu bằng `saveSearchConditions('users', $params)`.
  - Key màn hình = **route name của trang danh sách**.

## Middleware và authorization

Phân quyền đặt ở route (`auth`, `role:admin`), không kiểm tra role trong Controller. Xem `authentication-authorization.md`.
