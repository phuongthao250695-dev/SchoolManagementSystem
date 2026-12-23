<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherWorkHistory extends Model
{
    protected $fillable = [
        'teacher_id',
        'teacher_code',
        'position',
        'start_date',
        'end_date',
        'description',
    ];

    /**
     * Thêm mới 1 dòng lịch sử công tác. position và description do bên ngoài truyền vào,
     * start_date mặc định là hôm nay.
     *
     * @param  array<string, mixed>  $params  teacher_id, teacher_code, position, description, start_date
     */
    public function insert(array $params = []): TeacherWorkHistory
    {
        return TeacherWorkHistory::create([
            'teacher_id' => $params['teacher_id'],
            'teacher_code' => $params['teacher_code'],
            'position' => $params['position'],
            'description' => $params['description'] ?? null,
            'start_date' => $params['start_date'] ?? now()->toDateString(),
        ]);
    }

    /**
     * Kết thúc mọi lịch sử công tác chưa có end_date của teacher (khi inactive user):
     * Trả về số dòng đã cập nhật.
     */
    public function endAllByTeacher(int $teacherId, string $description): int
    {
        return TeacherWorkHistory::where('teacher_id', $teacherId)
            ->whereNull('end_date')
            ->update([
                'end_date' => now()->toDateString(),
                'description' => $description,
            ]);
    }

    /**
     * Kết thúc lịch sử công tác chưa có end_date của teacher theo position: end_date = $endDate (mặc định hôm nay).
     * Chỉ đụng dòng chưa kết thúc, không ghi đè end_date của các dòng cũ. Trả về số dòng đã cập nhật.
     */
    public function endByTeacher(int $teacherId, string $position, ?string $endDate = null): int
    {
        return TeacherWorkHistory::where('teacher_id', $teacherId)
            ->where('position', $position)
            ->whereNull('end_date')
            ->update(['end_date' => $endDate ?? now()->toDateString()]);
    }
}
