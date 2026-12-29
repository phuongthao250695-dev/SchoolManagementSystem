<?php

namespace App\Models;

use App\Enums\MClassStatus;
use App\Enums\SemesterStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TeachingAssignment extends Model
{
    protected $fillable = [
        'teacher_id',
        'class_id',
        'subject_id',
        'semester_id',
    ];

    /**
     * Thêm mới teaching assignment.
     * Bộ (teacher, class, subject, semester) là unique kể cả bản ghi đã xóa logic nên kiểm tra trước khi insert.
     *
     * @param  array<string, mixed>  $params
     *
     * @throws InvalidArgumentException khi bộ giá trị đã tồn tại
     */
    public function insert(array $params = []): TeachingAssignment
    {
        $data = [
            'teacher_id' => $params['teacher_id'],
            'class_id' => $params['class_id'],
            'subject_id' => $params['subject_id'],
            'semester_id' => $params['semester_id'],
        ];

        if (TeachingAssignment::where($data)->exists()) {
            throw new InvalidArgumentException('This teaching assignment already exists.');
        }

        return TeachingAssignment::create($data);
    }

    /**
     * Teacher đang được phân công giảng dạy hay không:
     * teaching_assignments (status = 0, chưa xóa) join m_classes và semesters đều có status = Active.
     */
    public function hasActiveAssignmentByTeacher(int $teacherId): bool
    {
        return DB::table('teaching_assignments as ta')
            ->leftJoin('m_classes as c', 'c.id', '=', 'ta.class_id')
            ->leftJoin('semesters as s', 's.id', '=', 'ta.semester_id')
            ->where('ta.teacher_id', $teacherId)
            ->where('ta.status', 0)
            ->where('ta.del_flg', 0)
            ->where('c.status', MClassStatus::Active->value)
            ->where('s.status', SemesterStatus::Active->value)
            ->exists();
    }

    /**
     * Danh sách teaching_assignments chưa bị xóa.
     *
     * @param  array<string, mixed>  $params
     */
    public function paginateListTeachingAssignments(array $params, int $perPage, ?string $sortColumn = null, ?string $sortDirection = null): LengthAwarePaginator
    {
        $query = $this->listTeachingAssignmentsQuery();
        $query = $this->whereConditions($query, $params);
        $query = $this->sortConditions($query, $sortColumn, $sortDirection);

        return $query->paginate($perPage)->through(fn ($item) => (array) $item);
    }

    /**
     * Danh sách teaching_assignments chưa xóa của user đang đăng nhập (teachers.user_id = $userId).
     *
     * @param  array<string, mixed>  $params
     */
    public function paginateListTeachingAssignmentsByUser(array $params, int $perPage, int $userId, ?string $sortColumn = null, ?string $sortDirection = null): LengthAwarePaginator
    {
        // Chỉ lấy bản ghi của chính user, không cho lọc theo teacher khác
        unset($params['teacher_id']);

        $query = $this->listTeachingAssignmentsQuery()->where('u.id', $userId);
        $query = $this->whereConditions($query, $params);
        $query = $this->sortConditions($query, $sortColumn, $sortDirection);

        return $query->paginate($perPage)->through(fn ($item) => (array) $item);
    }

    /**
     * Teaching assignment chưa xóa của user đang đăng nhập (teachers.user_id = $userId), trả [] nếu không tìm thấy.
     *
     * @return array<string, mixed>
     */
    public function getAssignmentByUser(int $id, int $userId): array
    {
        $assignment = DB::table('teaching_assignments as ta')
            ->leftJoin('teachers as t', 't.id', '=', 'ta.teacher_id')
            ->leftJoin('semesters as s', 's.id', '=', 'ta.semester_id')
            ->select('ta.id', 'ta.class_id', 's.status as semester_status')
            ->where('ta.id', $id)
            ->where('ta.del_flg', 0)
            ->where('t.user_id', $userId)
            ->first();

        return $assignment ? (array) $assignment : [];
    }

    protected function listTeachingAssignmentsQuery(): Builder
    {
        return DB::table('teaching_assignments as ta')
            ->leftJoin('semesters as s', 's.id', '=', 'ta.semester_id')
            ->leftJoin('teachers as t', 't.id', '=', 'ta.teacher_id')
            ->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('subjects as sub', 'sub.id', '=', 'ta.subject_id')
            ->leftJoin('m_classes as c', 'c.id', '=', 'ta.class_id')
            ->select(
                'ta.id',
                'ta.class_id',
                'ta.semester_id',
                's.name as semester_name',
                's.school_year',
                's.status as semester_status',
                'c.class_code',
                'c.status as class_status',
                'sub.name as subject_name',
                'sub.code as subject_code',
                't.teacher_code',
                'u.name as user_name',
            )
            ->where('ta.del_flg', 0)
            ->orderBy('ta.id');
    }

    /**
     * Danh sách teaching_assignments chưa xóa của 1 class, thuộc học kỳ đang diễn ra (start_date <= hôm nay <= end_date).
     * Không phân trang, không sort.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAssignmentsByClass(int $classId): array
    {
        $today = now()->toDateString();

        return DB::table('teaching_assignments as ta')
            ->leftJoin('semesters as s', 's.id', '=', 'ta.semester_id')
            ->leftJoin('teachers as t', 't.id', '=', 'ta.teacher_id')
            ->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('subjects as sub', 'sub.id', '=', 'ta.subject_id')
            ->leftJoin('m_classes as c', 'c.id', '=', 'ta.class_id')
            ->select(
                'ta.id',
                'sub.code as subject_code',
                'sub.name as subject_name',
                'u.name as user_name',
                's.name as semester_name',
                's.school_year',
            )
            ->where('ta.class_id', $classId)
            ->where('ta.del_flg', 0)
            ->where('s.start_date', '<=', $today)
            ->where('s.end_date', '>=', $today)
            ->orderBy('ta.id')
            ->get()
            ->map(fn ($item) => (array) $item)
            ->all();
    }

    /**
     * Lịch sử teaching_assignments chưa xóa của 1 class: các học kỳ trước học kỳ hiện tại trong cùng school_year.
     * Học kỳ hiện tại: start_date <= hôm nay <= end_date (nhiều học kỳ khớp thì lấy start_date muộn nhất).
     * Không có học kỳ hiện tại hoặc chưa có học kỳ nào trước đó thì trả về mảng rỗng. Không phân trang.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getHistoryAssignmentsByClass(int $classId): array
    {
        $today = now()->toDateString();

        $current = DB::table('semesters')
            ->select('school_year', 'start_date')
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->orderByDesc('start_date')
            ->first();

        if ($current === null) {
            return [];
        }

        return DB::table('teaching_assignments as ta')
            ->leftJoin('semesters as s', 's.id', '=', 'ta.semester_id')
            ->leftJoin('teachers as t', 't.id', '=', 'ta.teacher_id')
            ->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('subjects as sub', 'sub.id', '=', 'ta.subject_id')
            ->leftJoin('m_classes as c', 'c.id', '=', 'ta.class_id')
            ->select(
                'ta.id',
                'sub.code as subject_code',
                'sub.name as subject_name',
                'u.name as user_name',
                's.name as semester_name',
                's.school_year',
            )
            ->where('ta.class_id', $classId)
            ->where('ta.del_flg', 0)
            ->where('s.school_year', $current->school_year)
            ->where('s.end_date', '<', $current->start_date)
            ->orderBy('s.start_date')
            ->orderBy('ta.id')
            ->get()
            ->map(fn ($item) => (array) $item)
            ->all();
    }

    /**
     * Danh sách teaching_assignments chưa xóa của 1 class trong 1 học kỳ (màn hình teaching-assignments/edit).
     * Không phân trang, không sort.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAssignmentsByClassAndSemester(int $classId, int $semesterId): array
    {
        return DB::table('teaching_assignments as ta')
            ->leftJoin('semesters as s', 's.id', '=', 'ta.semester_id')
            ->leftJoin('teachers as t', 't.id', '=', 'ta.teacher_id')
            ->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('subjects as sub', 'sub.id', '=', 'ta.subject_id')
            ->leftJoin('m_classes as c', 'c.id', '=', 'ta.class_id')
            ->select(
                'ta.id',
                'ta.subject_id',
                'ta.teacher_id',
                'sub.code as subject_code',
                'sub.name as subject_name',
                'u.name as user_name',
                's.name as semester_name',
                's.school_year',
            )
            ->where('ta.class_id', $classId)
            ->where('ta.semester_id', $semesterId)
            ->where('ta.del_flg', 0)
            ->orderBy('ta.id')
            ->get()
            ->map(fn ($item) => (array) $item)
            ->all();
    }

    /**
     * Các môn học đang được phân công (status = 0, chưa xóa) của 1 class trong 1 học kỳ, mỗi môn 1 dòng.
     * Dùng để tạo cột môn học khi export điểm.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSubjectsByClassAndSemester(int $classId, int $semesterId): array
    {
        return DB::table('teaching_assignments as ta')
            ->join('subjects as su', 'su.id', '=', 'ta.subject_id')
            ->select('su.id', 'su.name')
            ->distinct()
            ->where('ta.class_id', $classId)
            ->where('ta.semester_id', $semesterId)
            ->where('ta.status', 0)
            ->where('ta.del_flg', 0)
            ->orderBy('su.id')
            ->get()
            ->map(fn ($item) => (array) $item)
            ->all();
    }

    /**
     * Class đã có phân công môn học này trong học kỳ chưa (bản ghi chưa xóa).
     */
    public function existsSubjectInClass(int $classId, int $semesterId, int $subjectId): bool
    {
        return TeachingAssignment::where('class_id', $classId)
            ->where('semester_id', $semesterId)
            ->where('subject_id', $subjectId)
            ->where('del_flg', 0)
            ->exists();
    }

    /**
     * Đổi giáo viên của 1 teaching assignment thuộc class + học kỳ (không đổi môn học).
     * Trả về false nếu không tìm thấy bản ghi (đã xóa hoặc không thuộc class/học kỳ).
     *
     * @throws InvalidArgumentException khi giáo viên không dạy môn này hoặc bộ giá trị đã tồn tại
     */
    public function updateTeacherByClass(int $id, int $classId, int $semesterId, int $teacherId): TeachingAssignment|false
    {
        $teachingAssignment = TeachingAssignment::where('id', $id)
            ->where('class_id', $classId)
            ->where('semester_id', $semesterId)
            ->where('del_flg', 0)
            ->first();

        if (! $teachingAssignment) {
            return false;
        }

        if (! (new Teacher)->canTeachSubject($teacherId, (int) $teachingAssignment->subject_id)) {
            throw new InvalidArgumentException('The selected teacher is not available for this subject.');
        }

        // Bộ (teacher, class, subject, semester) là unique kể cả bản ghi đã xóa logic
        $exists = TeachingAssignment::where([
            'teacher_id' => $teacherId,
            'class_id' => $classId,
            'subject_id' => $teachingAssignment->subject_id,
            'semester_id' => $semesterId,
        ])->where('id', '!=', $id)->exists();

        if ($exists) {
            throw new InvalidArgumentException('This teaching assignment already exists.');
        }

        $teachingAssignment->update(['teacher_id' => $teacherId]);

        return $teachingAssignment;
    }

    /**
     * @param  array<string, mixed>  $params  teacher_id, class_id, subject_id, active_semester_id, inactive_semester_id, grade_level
     */
    public function whereConditions(Builder $query, array $params = []): Builder
    {
        $columns = [
            'teacher_id' => 'ta.teacher_id',
            'class_id' => 'ta.class_id',
            'subject_id' => 'ta.subject_id',
            'grade_level' => 'c.grade_level',
        ];

        foreach ($columns as $field => $column) {
            if (isset($params[$field]) && is_scalar($params[$field]) && $params[$field] !== '') {
                $query->where($column, (int) $params[$field]);
            }
        }

        // Semester: active_semester_id HOẶC inactive_semester_id (chọn cả hai thì lấy cả hai semester)
        $semesterIds = [];

        foreach (['active_semester_id', 'inactive_semester_id'] as $field) {
            if (isset($params[$field]) && is_scalar($params[$field]) && $params[$field] !== '') {
                $semesterIds[] = (int) $params[$field];
            }
        }

        if ($semesterIds !== []) {
            $query->whereIn('ta.semester_id', $semesterIds);
        }

        return $query;
    }

    public function sortConditions(Builder $query, ?string $column = null, ?string $direction = null): Builder
    {
        if (empty($column) || ! in_array($direction, ['asc', 'desc'], true)) {
            return $query;
        }

        $wrappedColumn = $query->getGrammar()->wrap($column);

        // NULL luôn nằm cuối, thêm ta.id để thứ tự ổn định giữa các trang
        return $query->reorder()
            ->orderByRaw($wrappedColumn.' IS NULL')
            ->orderBy($column, $direction)
            ->orderBy('ta.id');
    }
}
