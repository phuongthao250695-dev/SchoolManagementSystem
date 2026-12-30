---
paths:
  - "resources/views/**/*.blade.php"
---

# Rule: Blade Views, Layouts và Components

## Quy tắc bắt buộc

- Trước khi viết HTML, **phải tìm màn hình có giao diện tương tự** và sao chép cấu trúc của nó (bảng mẫu bên dưới).
- Tái sử dụng layout, component, partial và CSS class có sẵn (Bootstrap 5 + `public/css/custom.css`, xem `css.md`). Chỉ thêm class mới khi thật sự cần.
- Không thay đổi layout hoặc HTML không liên quan đến yêu cầu.
- Không tạo component mới nếu component hiện có dùng được.
- Không thay đổi cách Controller truyền dữ liệu sang view.

## Layout

| Layout | Dùng cho | Đặc điểm |
|---|---|---|
| `layouts/admin.blade.php` | Mọi trang sau khi đăng nhập (dashboard, users) | Bootstrap CSS, Bootstrap Icons, jQuery, datepicker (CDN). Tự include sidebar/header. **Tự hiển thị flash `status` và `error`**. Có `@stack('styles')`, `@stack('scripts')` |
| `layouts/login.blade.php` | Chỉ trang `/login` | CSS riêng `public/css/login.css`, Bootstrap Icons (CDN). Không load Bootstrap, không có navbar. Tự hiển thị flash `status` |
| `layouts/app.blade.php` | Không còn dùng (chỉ `auth/register.blade.php`, route đang tắt) | CSS viết trong `<style>` (code cũ, xem `css.md`) |

Khung trang admin mới:

```blade
@extends('layouts.admin')

@section('title', 'Users List')   {{-- hiển thị ở <title>, tiêu đề trang và breadcrumb --}}

@section('content')
    ...
@endsection

@push('scripts')
<script> ... </script>
@endpush
```

Không hiển thị lại flash `status`/`error` trong view con, vì layout đã hiển thị.

## Component và partial

- Component được gọi bằng **`@include('components....')`**. Project **không dùng** `<x-...>` (class component hoặc anonymous component). Không chuyển sang `<x-...>`.
- Tên file bị đặt ngược: `components/navbar.blade.php` chứa **sidebar menu** (`<aside class="sidebar">`), còn `components/sidebar.blade.php` chứa **page header** (title, breadcrumb, user). Không đổi tên. Khi thêm menu thì sửa `navbar.blade.php`.
- Component dùng chung (`components/common/`):
  - `@include('components.common.pagination', ['paginator' => $items])`. Component tự `@pushOnce` CSS/JS của nó.
  - `@include('components.common.sortable-th', ['paginator' => $items, 'field' => 'name', 'label' => 'Name', 'class' => '...'])`. Giá trị `field` phải nằm trong `SORTABLE_COLUMNS` của Controller.
- Partial của module: `resources/views/<module>/partials/<tên>-list.blade.php`. Danh sách luôn tách thành partial để dùng chung cho lần load đầu (`index`) và AJAX (`search`).
- Tên file view: chữ thường, kebab-case cho partial/component (`user-list`, `sortable-th`), snake_case cho email (`welcome_email_registered`).

## Màn hình mẫu

| Loại màn hình | File mẫu | Cấu trúc |
|---|---|---|
| Danh sách + tìm kiếm | `users/index.blade.php` + `users/partials/user-list.blade.php` | Card tìm kiếm (`card panel-card`, `panel-header`, form `row g-3`, cột `col-12 col-md-6 col-xl-4`), card danh sách có badge tổng, nút Add, `list-loading-wrapper` + overlay, bảng `table table-hover align-middle mb-0 dashboard-table` |
| Form thêm / sửa | `users/create.blade.php`, `users/edit.blade.php` | `row g-4` 2 cột (`col-12 col-xl-5` / `col-xl-7`), mỗi cột là một `section.card.panel-card.h-100`, nút Cancel / Save căn phải `d-flex justify-content-end gap-2 mt-4` |
| Dashboard thống kê | `dashboard.blade.php` | `stat-card`, `stat-icon-*`, `panel-card`, `activity-list` |

Field trong form (copy đúng mẫu này):

```blade
<label for="email" class="form-label small fw-semibold text-body-secondary">
    Email <span class="text-danger">*</span>
</label>
<input type="text" id="email" name="email" value="{{ old('email', $email ?? '') }}"
       class="form-control @error('email') is-invalid @enderror" placeholder="example@domain.com">
@error('email')
    <div class="invalid-feedback">{{ $message }}</div>
@enderror
```

## Dữ liệu trong view

- Danh sách: mỗi dòng là **array** (`$user['name']`), không phải Eloquent model.
- Form sửa: các key của array chi tiết là biến riêng (`$name`, `$email`, `$teacher_code`). Luôn dùng `old('field', $field ?? '')`.
- Ngày: input `type="text"` + class `js-datepicker`, value dạng `Y-m-d`. Hiển thị bằng `formatDate()`.
- Field chỉ nhập số: `@digitsOnly(11)` (xem `helpers.md`). Option của select lấy từ Enum `cases()` (xem `enums.md`).
- Form: mọi form POST phải có `@csrf`. Mở form sửa bằng POST form kèm hidden `id` (xem `users/partials/user-list.blade.php`).
- Text hiển thị trên UI: tiếng Anh. Comment Blade `{{-- --}}`: tiếng Việt.
- Icon: Bootstrap Icons `<i class="bi bi-..."></i>`.

## View không dùng (không lấy làm mẫu)

`users/dashboard.blade.php` (không có route trỏ tới), `welcome.blade.php` (trang mặc định của Laravel, dùng Vite/Tailwind).
