<?php

namespace App\Enums;

enum UserGender: string
{
    case male = 'male';
    case female = 'female';

    /**
     * Tên hiển thị trên giao diện (tách khỏi giá trị lưu trong database).
     */
    public function label(): string
    {
        return match ($this) {
            self::male => 'Male',
            self::female => 'Female',
        };
    }
}
