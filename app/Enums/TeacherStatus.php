<?php

namespace App\Enums;

/**
 * Trạng thái công tác của giáo viên (teachers.status).
 * Khác với UserStatus (users.status = trạng thái tài khoản).
 */
enum TeacherStatus: int
{
    case Working = 0;
    case Resigned = 1;

    /**
     * Tên hiển thị trên giao diện (tách khỏi giá trị lưu trong database).
     */
    public function label(): string
    {
        return match ($this) {
            self::Working => 'Working',
            self::Resigned => 'Resigned',
        };
    }
}
