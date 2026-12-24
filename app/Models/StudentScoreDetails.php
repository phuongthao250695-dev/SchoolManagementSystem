<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StudentScoreDetails extends Model
{
    protected $fillable = [
        'student_score_id',
        'score_type',
        'score',
        'description',
    ];

    /**
     * Thêm mới 1 dòng điểm chi tiết.
     *
     * @param  array<string, mixed>  $params  student_score_id, score_type, score, description
     */
    public function insert(array $params = []): StudentScoreDetails
    {
        return StudentScoreDetails::create([
            'student_score_id' => $params['student_score_id'],
            'score_type' => $params['score_type'],
            'score' => $params['score'],
            'description' => $params['description'] ?? null,
        ]);
    }

    /**
     * Điểm chi tiết của 1 student_scores (chưa xóa) thuộc teaching assignment, không phân trang.
     * Không có dữ liệu thì trả về mảng rỗng.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getDetailsByStudentScore(int $studentScoreId, int $teachingAssignmentId): array
    {
        return DB::table('student_score_details as sd')
            ->leftJoin('student_scores as ss', 'ss.id', '=', 'sd.student_score_id')
            ->select('sd.id', 'sd.score_type', 'sd.score', 'sd.description')
            ->where('ss.id', $studentScoreId)
            ->where('ss.teaching_assignment_id', $teachingAssignmentId)
            ->where('ss.del_flg', 0)
            ->orderBy('sd.id')
            ->get()
            ->map(fn ($item) => (array) $item)
            ->all();
    }
}
