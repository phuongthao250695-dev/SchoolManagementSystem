<?php

namespace App\Enums;

/**
 * Trạng thái phân công giáo viên chủ nhiệm (class_teacher_assignments.status).
 */
enum ClassTeacherAssignmentStatus: int
{
    case Active = 0;
    case Inactive = 1;

    /**
     * Tên hiển thị trên giao diện (tách khỏi giá trị lưu trong database).
     */
    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Inactive => 'Inactive',
        };
    }
}
