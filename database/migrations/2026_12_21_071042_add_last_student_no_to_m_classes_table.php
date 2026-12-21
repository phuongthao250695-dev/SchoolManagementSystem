<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Bộ đếm số thứ tự student_code của từng class: chỉ tăng, nên mã đã cấp không bị dùng lại
        Schema::table('m_classes', function (Blueprint $table) {
            $table->unsignedInteger('last_student_no')->default(0)->after('school_year');
        });

        // Dữ liệu cũ: lấy số lớn nhất trong các mã CL{class_id}-... đã cấp
        foreach (DB::table('m_classes')->pluck('id') as $classId) {
            $lastNumber = DB::table('students')
                ->where('student_code', 'like', 'CL'.$classId.'-%')
                ->pluck('student_code')
                ->map(fn (string $code) => (int) Str::afterLast($code, '-'))
                ->max();

            if ($lastNumber) {
                DB::table('m_classes')->where('id', $classId)->update(['last_student_no' => $lastNumber]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_classes', function (Blueprint $table) {
            $table->dropColumn('last_student_no');
        });
    }
};
