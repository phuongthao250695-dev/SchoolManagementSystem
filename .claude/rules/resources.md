---
paths:
  - "app/Http/Resources/**/*.php"
---

# Rule: API Resources

## Hiện trạng

- Project **chưa có** API Resource, chưa có `routes/api.php`, chưa có Sanctum/Passport.
- JSON hiện chỉ dùng cho AJAX nội bộ (`UserController::search`), trả về **HTML partial đã render** chứ không trả dữ liệu thô. Format: `{success, total, message, url, html}`. Lỗi: `{success: false, message}`.
- `bootstrap/app.php` đã chuẩn bị sẵn: request `api/*` hoặc `expectsJson()` sẽ được render lỗi dạng JSON. Lỗi 405 trả `{success: false, message: 'HTTP method not allowed.'}`.

## Quy tắc

- **Không tạo API Resource hoặc API route khi chưa được yêu cầu.** AJAX cho màn hình admin tiếp tục theo pattern trả HTML partial (`controllers.md`).
- Khi người dùng yêu cầu làm API:
  1. Hỏi trước về format response (có giữ key `success` / `message` như hiện tại không, có dùng wrapper `data` mặc định của `JsonResource` không) và về cơ chế xác thực API (cần package, nên phải được phê duyệt).
  2. Đặt tên `<Model>Resource` / `<Model>Collection`, namespace `App\Http\Resources` (thêm subfolder module nếu người dùng đồng ý).
  3. Chỉ trả các field cần thiết. Không bao giờ trả `password`, `remember_token`.
  4. Relationship dùng `$this->whenLoaded('teacher')`, field điều kiện dùng `$this->when(...)`.
  5. Enum trả về cả `value` lẫn `label()` nếu client cần hiển thị.
  6. Ngày trả về theo định dạng `Y-m-d`. Định dạng hiển thị (`d/m/Y`) là việc của view hoặc client.
- Logic nghiệp vụ dùng chung giữa Web và API là trường hợp hợp lệ để tạo Service (`services.md`).
