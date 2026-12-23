<?php

namespace App\Models;

use App\Enums\ClassTeacherAssignmentStatus;
use Illuminate\Database\Eloquent\Model;

class ClassTeacherAssignment extends Model
{
    protected $fillable = [
        'class_id',
        'teacher_id',
        'class_code',
        'teacher_code',
        'teacher_name',
        'start_date',
        'end_date',
        'status',
    ];

    /**
     * Thêm mới 1 dòng phân công giáo viên chủ nhiệm. start_date mặc định là hôm nay.
     *
     * @param  array<string, mixed>  $params  class_id, teacher_id, class_code, teacher_code, teacher_name, start_date
     */
    public function insert(array $params = []): ClassTeacherAssignment
    {
        return ClassTeacherAssignment::create([
            'class_id' => $params['class_id'],
            'teacher_id' => $params['teacher_id'],
            'class_code' => $params['class_code'],
            'teacher_code' => $params['teacher_code'],
            'teacher_name' => $params['teacher_name'],
            'start_date' => $params['start_date'] ?? now()->toDateString(),
            'status' => ClassTeacherAssignmentStatus::Active->value,
        ]);
    }

    /**
     * Kết thúc mọi phân công chủ nhiệm đang hiệu lực của teacher: end_date = hôm nay, status = Inactive.
     * Trả về số dòng đã cập nhật.
     */
    public function endByTeacher(int $teacherId): int
    {
        return ClassTeacherAssignment::where('teacher_id', $teacherId)
            ->where('status', ClassTeacherAssignmentStatus::Active->value)
            ->update([
                'end_date' => now()->toDateString(),
                'status' => ClassTeacherAssignmentStatus::Inactive->value,
            ]);
    }

    /**
     * Kết thúc phân công đang hiệu lực của teacher với class: end_date = $endDate (mặc định hôm nay), status = Inactive.
     * Trả về số dòng đã cập nhật.
     */
    public function endByClassAndTeacher(int $classId, int $teacherId, ?string $endDate = null): int
    {
        return ClassTeacherAssignment::where('class_id', $classId)
            ->where('teacher_id', $teacherId)
            ->where('status', ClassTeacherAssignmentStatus::Active->value)
            ->update([
                'end_date' => $endDate ?? now()->toDateString(),
                'status' => ClassTeacherAssignmentStatus::Inactive->value,
            ]);
    }
}
