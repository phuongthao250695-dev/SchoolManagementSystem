<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class StudentScores extends Model
{
    protected $fillable = [
        'teaching_assignment_id',
        'student_id',
        'total_score',
    ];

    /**
     * Lấy student_scores của student trong teaching assignment (chưa xóa), chưa có thì thêm mới.
     * Có $studentScoreId thì phải khớp id đó.
     *
     * @throws InvalidArgumentException khi có $studentScoreId nhưng không khớp bản ghi nào
     */
    public function findOrInsert(int $teachingAssignmentId, int $studentId, ?int $studentScoreId = null): StudentScores
    {
        $query = StudentScores::where('teaching_assignment_id', $teachingAssignmentId)
            ->where('student_id', $studentId)
            ->where('del_flg', 0);

        if ($studentScoreId !== null) {
            $query->where('id', $studentScoreId);
        }

        $studentScore = $query->orderBy('id')->first();

        if ($studentScore !== null) {
            return $studentScore;
        }

        if ($studentScoreId !== null) {
            throw new InvalidArgumentException('Student score not found.');
        }

        return StudentScores::create([
            'teaching_assignment_id' => $teachingAssignmentId,
            'student_id' => $studentId,
        ]);
    }
}
