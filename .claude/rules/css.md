---
paths:
  - "public/css/**/*.css"
  - "resources/views/**/*.blade.php"
---

# Rule: CSS

## Quy tắc bắt buộc (yêu cầu của người dùng)

1. CSS custom **phải** được viết trong `public/css/custom.css` (file đã tồn tại, load trong `layouts/admin.blade.php` và `layouts/app.blade.php`). Ngoại lệ: trang `/login` dùng file riêng `public/css/login.css` (theo yêu cầu người dùng).
2. Đọc file này trước khi thêm CSS, để kiểm tra class có sẵn và cách viết hiện tại.
3. Tái sử dụng class có sẵn: Bootstrap 5 utility trước, sau đó đến class trong `custom.css`.
4. **Không** viết CSS inline (`style="..."`) trong HTML hoặc Blade.
5. **Không** viết CSS trong file Blade, **không** dùng thẻ `<style>`.
6. **Không** tạo file CSS mới. Chỉ tạo khi người dùng yêu cầu rõ ràng.
7. Không sửa CSS của framework hoặc vendor (Bootstrap qua CDN, `vendor/`, `node_modules/`).
8. Không ghi đè selector đang dùng chung theo cách làm ảnh hưởng trang khác. Ưu tiên selector có phạm vi giới hạn (vd `.dashboard-table .table-col-name`, hoặc thêm class riêng cho màn hình).
9. Nếu cần JavaScript để thay đổi giao diện, xem `javascript.md`.

## Cách viết trong `custom.css`

- Chia thành section, mỗi section có banner comment:

```css
/* ---------------------------------------------------------
   Table
   --------------------------------------------------------- */
```

- Thêm CSS mới vào **đúng section liên quan** (Layout, Sidebar, Header, Dashboard Cards, Table, Responsive, Loading overlay, Datepicker). Nếu không có section phù hợp thì thêm section mới ở cuối file, trước block responsive nếu là style chung.
- Dùng biến trong `:root` thay cho mã màu cứng khi có sẵn: `var(--sidebar-active-bg)` (màu chính `#3d5af1`), `var(--sidebar-bg)`, `var(--admin-radius)`, `var(--admin-shadow)`, `var(--admin-body-bg)`.
- Màu viền và text phụ hay dùng: `#eef0f5` (border), `#6b7280` (text muted).
- Tên class kebab-case theo block: `.sidebar-link`, `.panel-card`, `.panel-title`, `.stat-card`, `.table-sort-link`, `.list-loading-overlay`.
- Biến thể trạng thái: `.status-badge` + `.status-active` / `.status-pending` / `.status-closed`. Trạng thái động: `.active`.
- Class `js-*` (vd `js-datepicker`, `js-pagination-per-page`) chỉ là hook cho JavaScript, **không** gắn style.
- Responsive theo breakpoint Bootstrap: `@media (max-width: 991.98px)`, `@media (max-width: 575.98px)`.
- Format: 4 spaces, mỗi thuộc tính một dòng, comment tiếng Việt cho rule không hiển nhiên.

## Class có sẵn hay dùng

`panel-card`, `panel-header`, `panel-title`, `stat-card`, `stat-icon-{primary|success|warning|info}`, `dashboard-table`, `table-col-name`, `status-badge status-{active|pending|closed}`, `list-loading-wrapper`, `list-loading-overlay`, `page-header`, `page-title`.

## Ngoại lệ đang tồn tại (không làm theo, không tự sửa)

- `public/css/pagination.css`: CSS riêng của component pagination, được load bằng `@pushOnce('styles')` trong `components/common/pagination.blade.php`. Đây là file có sẵn. CSS mới **không** tạo file theo kiểu này, mà viết vào `custom.css`.
- `layouts/app.blade.php` và `welcome.blade.php` có thẻ `<style>`. Không mở rộng, không thêm `<style>` mới.
- `layouts/admin.blade.php` load `/css/custom.css` (đường dẫn tuyệt đối), còn `layouts/app.blade.php` dùng `asset('css/custom.css')`. Khi thêm asset mới, dùng `asset()`, giống component pagination.
- `resources/css/app.css` (Tailwind/Vite) không được layout admin sử dụng. **Không viết CSS vào đây.**
