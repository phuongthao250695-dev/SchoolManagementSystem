<?php

namespace App\Enums;

enum StudentGender: string
{
    case Male = 'male';
    case Female = 'female';

    /**
     * Tên hiển thị trên giao diện (tách khỏi giá trị lưu trong database).
     */
    public function label(): string
    {
        return match ($this) {
            self::Male => 'Male',
            self::Female => 'Female',
        };
    }
}
