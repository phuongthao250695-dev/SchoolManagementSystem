<?php

namespace App\Enums;

enum MClassGradeLevel: int
{
    case Level10 = 10;
    case Level11 = 11;
    case Level12 = 12;

    /**
     * Tên hiển thị trên giao diện (tách khỏi giá trị lưu trong database).
     */
    public function label(): string
    {
        return match ($this) {
            self::Level10 => '10',
            self::Level11 => '11',
            self::Level12 => '12',
        };
    }
}
