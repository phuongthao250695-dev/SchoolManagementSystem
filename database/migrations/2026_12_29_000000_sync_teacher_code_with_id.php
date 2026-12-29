<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Thống nhất teacher_code = teachers.id, kể cả bản sao mã ở các bảng lịch sử.
     * Mã cũ đều bắt đầu bằng "00" nên không đụng unique với mã mới khi cập nhật lần lượt.
     */
    public function up(): void
    {
        DB::transaction(function () {
            foreach (DB::table('teachers')->orderBy('id')->pluck('id') as $id) {
                $code = ['teacher_code' => (string) $id];

                DB::table('teachers')->where('id', $id)->update($code);
                DB::table('class_teacher_assignments')->where('teacher_id', $id)->update($code);
                DB::table('teacher_work_histories')->where('teacher_id', $id)->update($code);
            }
        });
    }

    /**
     * Không khôi phục được mã cũ (mã cũ không suy ra được từ id).
     */
    public function down(): void {}
};
