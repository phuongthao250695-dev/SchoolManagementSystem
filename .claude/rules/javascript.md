---
paths:
  - "public/js/**/*.js"
  - "resources/js/**/*.js"
  - "resources/views/**/*.blade.php"
---

# Rule: JavaScript

## Thư viện có sẵn (load trong `layouts/admin.blade.php`)

- **jQuery 3.7.1** và **bootstrap-datepicker 1.10.0** (CDN), dùng được trên mọi trang admin.
- **Bootstrap JS KHÔNG được load** (chỉ có CSS). Các component cần JS của Bootstrap (modal, dropdown, collapse, tooltip, alert dismiss, toast) **sẽ không hoạt động**. Nếu cần dùng thì phải hỏi người dùng có thêm `bootstrap.bundle.min.js` không, không tự thêm.
- Không thêm thư viện hoặc CDN mới khi chưa được phê duyệt.
- `resources/js/app.js` gần rỗng và Vite không được layout admin dùng, nên **không viết code vào đây**.

## Vị trí code

- **JS riêng của một màn hình**: viết inline ở cuối view, trong `@push('scripts')`, bọc trong `$(function () { ... });`. Mẫu: `resources/views/users/index.blade.php`.
- **JS dùng chung cho component**: file trong `public/js/<component>.js`, IIFE với `'use strict'`, dùng event delegation để vẫn chạy được sau khi nội dung được nạp lại bằng AJAX. Load bằng `@pushOnce('scripts')` + `defer`. Mẫu: `public/js/pagination.js` + `components/common/pagination.blade.php`. Chỉ tạo file mới khi script được dùng ở nhiều màn hình.
- **JS dùng chung toàn admin**: đặt trong `layouts/admin.blade.php` (hiện có `window.initDatepicker`). Không sửa khi chưa được yêu cầu.

## Convention

- Cache jQuery object vào `const` có tiền tố `$`: `const $form = $('#userSearchForm');`.
- ID phần tử camelCase theo module: `#userSearchForm`, `#userListContent`, `#btnSearch`, `#btnResetSearch`. Hook dạng class dùng tiền tố `js-`.
- Comment tiếng Việt. Message hiển thị cho người dùng bằng tiếng Anh.
- Ẩn/hiện bằng class Bootstrap `d-none`, không thay đổi style bằng JS.

## Mẫu AJAX (từ `users/index.blade.php`)

```js
$.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

$.ajax({
    url: "{{ route('users/search') }}",
    type: 'POST',
    data: new FormData($form[0]),
    dataType: 'json',
    processData: false,
    contentType: false,
    beforeSend: function () { /* ẩn alert, hiện overlay #...Loading, disable nút */ },
    success: function (res) {
        if (res.success) {
            $content.html(res.html);
            $total.text(res.total);
            if (res.url) window.history.replaceState(null, '', res.url);   // giữ bộ lọc khi F5
        } else {
            $alert.text(res.message || 'Search failed.').removeClass('d-none');
        }
    },
    error: function (xhr) {
        // 422: gộp xhr.responseJSON.errors; 419: session hết hạn; còn lại: xhr.responseJSON.message
    },
    complete: function () { /* ẩn overlay, enable nút */ }
});
```

- Meta `csrf-token` đã có trong `layouts/admin.blade.php`.
- Form chạy AJAX phải chặn submit thường (`$form.on('submit', e => { e.preventDefault(); ... })`), để nhấn Enter cũng gọi AJAX.

## Datepicker

- Dùng: `<input type="text" name="xxx" class="form-control js-datepicker" value="Y-m-d">`. Người dùng thấy `dd/mm/yyyy`. Hidden input cùng `name` (tự sinh) gửi `yyyy-mm-dd` lên server.
- Xóa giá trị: `$(input).datepicker('clearDates')`.
- Nếu nạp HTML mới có `.js-datepicker` bằng AJAX thì phải gọi `window.initDatepicker(container)` sau khi chèn.
