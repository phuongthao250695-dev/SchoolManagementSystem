<?php

namespace App\Enums;

enum UserStatus: int
{
    case active = 0;
    case inactive = 1;

    /**
     * Tên hiển thị trên giao diện (tách khỏi giá trị lưu trong database).
     */
    public function label(): string
    {
        return match ($this) {
            self::active => 'Active',
            self::inactive => 'Inactive',
        };
    }
}
