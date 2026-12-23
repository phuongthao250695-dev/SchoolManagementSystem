<?php

namespace App\Enums;

/**
 * Trạng thái lớp học (m_classes.status).
 */
enum MClassStatus: int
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
