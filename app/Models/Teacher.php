<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    protected $fillable = [
        'user_id',
        'teacher_code',
        'full_name',
        'date_of_birth',
        'gender',
        'phone',
        'address',
        'employment_date',
        'resignation_date'
    ];

    public function user(): BelongsTo
    {
        return $this->BelongsTo(User::class);
    }

    public function insert($user_id = '', $user_name = '', $params = [])
    {
        if (empty($user_id)) {
            return false;
        }

        $maxId = Teacher::max('id');

        $teacher = Teacher::create([
            'user_id' => $user_id,
            'teacher_code' => '00' . ($maxId + 1),
            'full_name' => $user_name,
            'date_of_birth' => $params['date_of_birth'],
            'gender' => $params['gender'],
            'address' => $params['address'],
            'phone' => $params['phone'],
            'employment_date' => $params['employment_date'],
            'resignation_date' => $params['resignation_date'] ?? null,
        ]);

        return $teacher;
    }

    /**
     * Lấy teacher theo users.id (quan hệ 1-1 qua teachers.user_id).
     */
    public function getByUserId($user_id = ''): ?Teacher
    {
        if (empty($user_id)) {
            return null;
        }

        return Teacher::where('user_id', $user_id)->first();
    }

    /**
     * Cập nhật teacher theo users.id. full_name luôn lấy theo users.name.
     * teacher_code không cập nhật (ô nhập đang disabled, mã được sinh khi insert).
     */
    public function updateByUserId($user_id = '', $user_name = '', $params = []): bool
    {
        $teacher = $this->getByUserId($user_id);

        if (!$teacher) {
            return false;
        }

        return $teacher->update([
            'full_name' => $user_name,
            'date_of_birth' => $params['date_of_birth'] ?? null,
            'gender' => $params['gender'] ?? null,
            'address' => $params['address'] ?? null,
            'phone' => $params['phone'] ?? null,
            'employment_date' => $params['employment_date'],
            'resignation_date' => $params['resignation_date'] ?? null,
        ]);
    }
}
