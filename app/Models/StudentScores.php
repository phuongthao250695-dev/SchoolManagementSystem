<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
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

    /**
     * Điểm của 1 student theo từng môn trong 1 semester của class (teaching_assignments.status = 0).
     * Mỗi môn 1 dòng, điểm cùng loại nối bằng ", " theo thứ tự nhập (môn chưa có điểm thì để null).
     * Gom nhóm bằng PHP để không phụ thuộc GROUP_CONCAT của từng loại database.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getScoresBySubject(int $classId, int $studentId, int $semesterId): array
    {
        $rows = DB::table('teaching_assignments as ta')
            ->join('subjects as su', 'su.id', '=', 'ta.subject_id')
            ->leftJoin('student_scores as ss', function ($join) use ($studentId) {
                $join->on('ss.teaching_assignment_id', '=', 'ta.id')
                    ->where('ss.student_id', $studentId)
                    ->where('ss.del_flg', 0);
            })
            ->leftJoin('student_score_details as ssd', 'ssd.student_score_id', '=', 'ss.id')
            ->select('su.id as subject_id', 'su.name as subject_name', 'ssd.score_type', 'ssd.score')
            ->where('ta.class_id', $classId)
            ->where('ta.semester_id', $semesterId)
            ->where('ta.status', 0)
            ->where('ta.del_flg', 0)
            ->orderBy('su.id')
            ->orderBy('ssd.id')
            ->get();

        $subjects = [];

        foreach ($rows as $row) {
            $subjects[$row->subject_id] ??= [
                'subject_id' => $row->subject_id,
                'subject_name' => $row->subject_name,
                'regular' => [],
                'fifteen_minute' => [],
                'midterm' => [],
                'final' => [],
            ];

            if ($row->score_type !== null) {
                $subjects[$row->subject_id][$row->score_type][] = rtrim(rtrim(number_format((float) $row->score, 2, '.', ''), '0'), '.');
            }
        }

        return array_values(array_map(function (array $subject) {
            foreach (['regular', 'fifteen_minute', 'midterm', 'final'] as $type) {
                $subject[$type] = $subject[$type] === [] ? null : implode(', ', $subject[$type]);
            }

            return $subject;
        }, $subjects));
    }
}
