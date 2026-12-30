<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tạo lịch sử class cho các student có trước khi có bảng student_class_histories
     * (kể cả student đã xóa mềm, để khi khôi phục vẫn có lịch sử).
     * Student đã có lịch sử hoặc chưa có class thì bỏ qua, nên chạy lại không bị trùng.
     */
    public function up(): void
    {
        DB::transaction(function () {
            $students = DB::table('students as s')
                ->join('m_classes as c', 'c.id', '=', 's.class_id')
                ->whereNotExists(fn ($query) => $query->from('student_class_histories as h')->whereColumn('h.student_id', 's.id'))
                ->orderBy('s.id')
                ->get(['s.id', 's.class_id', 's.created_at', 's.updated_at', 'c.school_year']);

            $now = now();

            foreach ($students as $student) {
                DB::table('student_class_histories')->insert([
                    'student_id' => $student->id,
                    'class_id' => $student->class_id,
                    // Bản ghi cũ thiếu created_at thì lấy updated_at (start_date bắt buộc có giá trị)
                    'start_date' => Carbon::parse($student->created_at ?? $student->updated_at ?? $now)->toDateString(),
                    'school_year' => $student->school_year,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    /**
     * Không xóa: không phân biệt được dòng đồng bộ với dòng do chức năng tạo ra sau này.
     */
    public function down(): void {}
};
