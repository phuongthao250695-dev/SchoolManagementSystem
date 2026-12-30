<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

---

# PROJECT BRAIN – Hướng dẫn dự án cho Claude Code

> Khối `<laravel-boost-guidelines>` phía trên là nội dung cố định, phải giữ nguyên. Rule chuyên môn nằm trong `.claude/rules/` (mục G). Không dùng `AGENTS.md` để quản lý rule.

**Môi trường:** PHP 8.5.13 và Composer 2.8.11 đã có sẵn. `laravel/boost` đã cài nhưng **chưa chạy** `php artisan boost:install`. Lệnh này ghi đè file hướng dẫn, nên chỉ chạy khi người dùng đồng ý; chạy xong phải kiểm tra lại phần nội dung bên dưới.

## A. Technology Stack

- Laravel **v13.46.0**, PHP `^8.5`. Code dùng `array_any()`, `#[\Override]`, typed const, attribute `#[Fillable]` / `#[Hidden]`.
- Database: SQLite mặc định. Test dùng SQLite `:memory:`. Session, cache và queue dùng driver `database`.
- Giao diện admin: Bootstrap **5.3.3 (chỉ CSS, không load Bootstrap JS)**, Bootstrap Icons, jQuery 3.7.1, bootstrap-datepicker. Tất cả qua CDN trong `layouts/admin.blade.php`.
- CSS: `public/css/custom.css` (cộng `pagination.css`; trang `/login` dùng `login.css`). JS: jQuery inline trong `@push('scripts')` và `public/js/pagination.js`.
- Vite 8 và Tailwind 4 có cấu hình nhưng chỉ `welcome.blade.php` dùng. Layout admin/auth **không** dùng Vite.
- Test: PHPUnit 12 (không dùng Pest). Code style: Laravel Pint.

## B. Architecture Overview

```
app/Enums/                      UserRole, UserStatus, UserGender
app/Events/ app/Listeners/      UserRegistered → SendWelcomeEmail (event discovery)
app/Helpers/CommonHelper.php    Global helper (composer "files")
app/Http/Controllers/<Module>/  Auth/, Users/ (+ Concerns/HandlesPagination)
app/Http/Requests/<Module>/     Auth/, Users/
app/Http/Middleware/            EnsureUserHasRole (alias "role")
app/Models/  app/Services/      User, Teacher, SearchHistory / AuthService
config/custom.php  lang/en/custom.php   Config và message dùng chung
resources/views/<module>/       auth/, users/ (+ partials/), layouts/, components/, emails/
```

Luồng request:

```
routes/web.php → middleware (guest | auth | auth + role:admin) → FormRequest → Controller
   ├─ Module Auth : Controller → AuthService → Eloquent User
   └─ Module Users: Controller → instance method của Model (Query Builder, trả array | Model | false)
                    DB transaction đặt ở Controller
   → Blade (layouts.admin / layouts.login) hoặc JSON (AJAX trả HTML partial)
```

- Controller tạo dependency bằng `new` trong `__construct()`, không dùng constructor injection.
- Module CRUD mới làm theo module Users: logic nằm trong Model, chỉ tạo Service khi được yêu cầu hoặc logic phức tạp/dùng lại.
- Đọc dữ liệu bằng `DB::table()` có alias và join (`users as u` LEFT JOIN `teachers as t`). Ghi dữ liệu bằng Eloquent `create()` / `update()`.
- `event(new ...)` được gọi **sau** `DB::commit()`. Listener tự đăng ký qua event discovery (không dùng `Event::listen`).
- `bootstrap/app.php`: trả JSON cho `api/*` hoặc khi `expectsJson()`. Lỗi 405 trên web thì redirect về `dashboard` kèm flash `error`.

## C. Global Coding Conventions

Chi tiết từng loại file nằm trong `.claude/rules/`.

- **Style**: PSR-12/Pint, 4 spaces, LF. **Không chạy Pint cho cả project**, chỉ cho file mới (`vendor/bin/pint --test <file>`).
- **Naming**:
  - Class dùng PascalCase. Method và biến mới dùng camelCase (giữ nguyên tham số snake_case cũ).
  - Column và key input dùng snake_case.
  - Route name dạng `module/action`. View dùng `users.partials.user-list`.
- **Namespace**: `App\...`, đặt theo folder module (`App\Http\Controllers\Users`).
- **Type**: khai báo type cho tham số và return. Dùng PHPDoc cho mảng (`@param array<string, mixed> $params`).
- **Comment**: viết tiếng Việt. Text UI và message lỗi viết tiếng Anh, message dùng chung đặt trong `lang/en/custom.php`.
- **Error handling**: `try/catch` → `report($e)` → redirect với flash `error` và `withInput()`. Flash thành công dùng key `status`.
- **Logging**: `Log::info()` / `Log::error()` kèm context array. Không log password.
- **Query**: select cột cụ thể, sort theo whitelist, dùng binding, danh sách luôn `paginate()`.
- **Validation**: FormRequest cho create/update. Chỉ validate inline khi là tham số đơn giản.
- **Authorization**: phân quyền ở route (`auth`, `role:admin`). Không có Policy/Gate. `authorize()` trả `true`.
- **Security**: không thêm `role` vào Fillable. Có CSRF cho mọi POST/AJAX. Không gọi `env()` ngoài `config/`.

## D. Nguyên tắc bám sát code hiện tại

1. Tìm file đang làm chức năng tương tự để làm mẫu (module Users là mẫu chuẩn cho CRUD).
2. Tái sử dụng class, method, helper, component, CSS class và JS có sẵn. Chỉ tạo file mới khi thực sự cần.
3. Không refactor phần không liên quan. Thấy lỗi thì báo cáo, không tự sửa.
4. Không đổi tên file, class, method, biến, column, kể cả tên chưa đúng convention.
5. Không thay đổi cấu trúc database khi chưa được đồng ý.
6. Không thêm abstraction mà project chưa dùng (Repository, DTO, Action, Interface...). Không chuyển đổi kiến trúc.
7. Không làm ảnh hưởng chức năng đang hoạt động.

> **Sửa ít nhất có thể, tái sử dụng tối đa, bảo toàn kiến trúc hiện tại.**

## E. Quy tắc sử dụng thư viện

- Không tự cài package (Composer/npm), không thêm CDN, không thay thế package hiện có. Ưu tiên Laravel native và thư viện đã có.
- Muốn đề xuất package mới thì phải nêu lý do code hiện tại không giải quyết được. Chỉ cài khi người dùng phê duyệt rõ ràng.
- Quy tắc này áp dụng cả với `composer require` / `boost:install` trong khối Boost ở trên.

## F. Quy trình làm việc

**Khi nhận task**, xác định từ yêu cầu (có thể theo mẫu `Module/Model`, `Chức năng`, `Loại`, `File liên quan`, `Database`, `Ràng buộc`, `Kiểm tra`) hoặc tự tìm trong source code:

- **Module/Model**: tên người dùng đưa ra là cơ sở xác định module. Kiểm tra tên class thực tế trong `app/Models`, không tự suy đoán. Ánh xạ sang file theo bảng dưới.
- **Phạm vi**: nếu yêu cầu chưa rõ (vd "làm chức năng quản lý Users") thì hỏi ngắn gọn, **không tự làm toàn bộ CRUD**. Không hỏi lại những gì đã có trong yêu cầu hoặc tìm được trong code.
- **Database**: nếu cần thêm hoặc đổi column/table thì **hỏi trước khi tạo migration**.
- **File đã tồn tại** thì sửa file đó, không tạo file trùng chức năng.

| Thành phần | Quy ước | Ví dụ (module Users) |
|---|---|---|
| Module / folder | PascalCase số nhiều | `Users` |
| Model | PascalCase số ít, `app/Models` | `App\Models\User` |
| Controller | `app/Http/Controllers/<Module>/<Model>Controller.php` | `Users/UserController.php` |
| Request | `app/Http/Requests/<Module>/<Action><Model>Request.php` | `Users/CreateUserRequest.php` |
| View | `resources/views/<module chữ thường>/` | `users/index.blade.php`, `users/partials/user-list.blade.php` |
| Route name | `<module>` và `<module>/<action>` | `users`, `users/create`, `users/search` |
| Enum | `<Model><Column>` | `UserRole`, `UserStatus` |

**Trước khi code**: tìm file liên quan (Controller, Request, Model, View, Route, CSS/JS), tìm chức năng tương tự, đọc rule ở mục G, liệt kê file cần tạo/sửa. Task nhiều thành phần thì lập kế hoạch trước.

**Sau khi code**:
- Đọc lại file đã đổi. Kiểm tra class CSS có trong `custom.css` hoặc Bootstrap.
- Kiểm tra route, view dùng chung và partial AJAX.
- Chạy test và so sánh với trạng thái nền: **toàn bộ test đang pass** (xem `testing.md`).
- Báo cáo file đã tạo/sửa và những điểm chưa xác minh được.

```sh
php artisan test [--filter=LoginTest]          # SQLite in-memory
php artisan route:list --path=users
php artisan event:list --event="App\Events\UserRegistered"
vendor/bin/pint --test app/Path/To/File.php    # chỉ kiểm tra, không sửa
php artisan view:clear                         # sau khi sửa Blade directive
composer dev                                   # server + queue + log + vite
# Cần người dùng cho phép: migrate, db:seed, composer require, npm install
```

## G. Hệ thống rule (`.claude/rules/`)

Rule có `paths` được **tự nạp khi đọc file khớp glob**. Khi **tạo file mới** ở vị trí chưa có file nào, phải **chủ động đọc** rule tương ứng trước khi viết.

| File rule | Nội dung | Phạm vi (`paths`) |
|---|---|---|
| [enums.md](.claude/rules/enums.md) | Đặt tên Enum (Model + column), case PascalCase, label | `app/Enums/**` |
| [events-listeners.md](.claude/rules/events-listeners.md) | Event, Listener, Mail, dispatch sau commit | `app/Events/**`, `app/Listeners/**`, `app/Mail/**`, `resources/views/emails/**` |
| [helpers.md](.claude/rules/helpers.md) | `CommonHelper.php`, guard `function_exists`, Blade directive | `app/Helpers/**`, `BladeDirectiveServiceProvider.php`, Blade |
| [controllers.md](.claude/rules/controllers.md) | Controller theo module, transaction, View/JSON, phân trang, sort | `app/Http/Controllers/**` |
| [requests.md](.claude/rules/requests.md) | Form Request theo module, rules, messages | `app/Http/Requests/**` |
| [models.md](.claude/rules/models.md) | Fillable, casts, relationship, query method | `app/Models/**` |
| [services.md](.claude/rules/services.md) | Khi nào tạo Service, mẫu `AuthService` | `app/Services/**` |
| [resources.md](.claude/rules/resources.md) | API Resource (chưa dùng) | `app/Http/Resources/**` |
| [routes.md](.claude/rules/routes.md) | Middleware group, đặt tên route, HTTP method | `routes/**` |
| [authentication-authorization.md](.claude/rules/authentication-authorization.md) | Login/register, rate limit, `role`, khi thiếu quyền | Auth controllers/requests, `AuthService`, middleware, `bootstrap/app.php`, `views/auth/**` |
| [database.md](.claude/rules/database.md) | Migration, schema, seeder, factory | `database/**` |
| [blade-views.md](.claude/rules/blade-views.md) | Layout, component, partial, màn hình list/form | `resources/views/**/*.blade.php` |
| [css.md](.claude/rules/css.md) | CSS viết trong `public/css/custom.css` (riêng `/login`: `login.css`), cấm inline/`<style>` | `public/css/**`, Blade |
| [javascript.md](.claude/rules/javascript.md) | jQuery, AJAX, datepicker | `public/js/**`, `resources/js/**`, Blade |
| [testing.md](.claude/rules/testing.md) | PHPUnit Feature test, trạng thái test | `tests/**`, `phpunit.xml` |

Tài liệu thêm: `docs/authentication-changes.md` (một phần đã cũ, rule được ưu tiên) và `docs/welcome-email-duplicate-fix.md`.
