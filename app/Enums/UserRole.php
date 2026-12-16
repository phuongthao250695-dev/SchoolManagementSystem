<?php

namespace App\Enums;

// Định nghĩa các role hợp lệ (`User`, `Admin`) dùng để phân quyền
enum UserRole: string
{
    // Case: không phải kiểu dữ liệu mà là nhánh điều kiện bên trong khối switch. Khi giá trị biểu thức của switch khớp với giá trị sau case, đoạn code tương ứng sẽ chạy.
    case User = 'user';
    case Admin = 'admin';

    /**
     * Tên hiển thị trên giao diện (tách khỏi giá trị lưu trong database).
     */
    public function label(): string
    {
        return match ($this) {
            self::User => 'User',
            self::Admin => 'Administrator',
        };
    }
}
