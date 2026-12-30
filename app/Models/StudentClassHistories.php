<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StudentClassHistories extends Model
{
    protected $fillable = [
        'student_id',
        'class_id',
        'start_date',
        'end_date',
        'school_year',
    ];

    /**
     * Lịch sử class của 1 student (cũ trước), màn hình students/edit: không phân trang, không sort.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getHistoriesByStudent(int $studentId): array
    {
        return DB::table('student_class_histories as h')
            ->leftJoin('m_classes as c', 'c.id', '=', 'h.class_id')
            ->select('h.class_id', 'c.class_name', 'h.start_date', 'h.end_date', 'h.school_year')
            ->where('h.student_id', $studentId)
            ->orderBy('h.id')
            ->get()
            ->map(fn ($item) => (array) $item)
            ->all();
    }

    /**
     * Mở dòng lịch sử mới: student bắt đầu học class từ hôm nay.
     */
    public function startHistory(int $studentId, MClass $class): StudentClassHistories
    {
        return StudentClassHistories::create([
            'student_id' => $studentId,
            'class_id' => $class->id,
            'start_date' => now()->toDateString(),
            'school_year' => $class->school_year,
        ]);
    }

    /**
     * Kết thúc dòng lịch sử đang mở (end_date null) vào hôm nay.
     * Các dòng đã kết thúc trước đó giữ nguyên end_date.
     */
    public function closeCurrentHistory(int $studentId): void
    {
        StudentClassHistories::where('student_id', $studentId)
            ->whereNull('end_date')
            ->update(['end_date' => now()->toDateString()]);
    }
}
