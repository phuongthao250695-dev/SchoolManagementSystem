<?php

namespace App\Models;

use App\Enums\StudentStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class Student extends Model
{
    protected $fillable = [
        'student_code',
        'full_name',
        'date_of_birth',
        'gender',
        'address',
        'parent_name',
        'parent_phone',
        'parent_email',
        'class_id',
    ];

    /**
     * Thêm mới student, tự sinh student_code và mở lịch sử class. Trả về false nếu không tìm thấy class.
     * Phải gọi trong DB transaction: dòng class bị khóa để 2 request cùng class không sinh trùng mã.
     *
     * @param  array<string, mixed>  $params
     */
    public function insert(array $params = []): Student|false
    {
        // lockForUpdate() có tác dụng bảo vệ dữ liệu trong phạm vi transaction. Trong trường hợp có 1 user khác đang tạo mới student, phải chờ user đó hoàn thành transaction mới thực hiện tác vụ này
        $class = MClass::query()->where('del_flg', 0)->lockForUpdate()->find((int) ($params['class_id'] ?? 0));

        if ($class === null) {
            return false;
        }

        $student = Student::create([
            'student_code' => $this->generateStudentCode($class),
            'full_name' => $params['full_name'],
            'date_of_birth' => $params['date_of_birth'] ?? null,
            'gender' => $params['gender'] ?? null,
            'address' => $params['address'] ?? null,
            'parent_name' => $params['parent_name'] ?? null,
            'parent_phone' => $params['parent_phone'] ?? null,
            'parent_email' => $params['parent_email'] ?? null,
            'class_id' => $class->id,
        ]);

        (new StudentClassHistories)->startHistory($student->id, $class);

        return $student;
    }

    /**
     * Chi tiết 1 student, trả [] nếu không tìm thấy.
     *
     * @return array<string, mixed>
     */
    public function getStudentDetail(int $id): array
    {
        $student = DB::table('students as s')
            ->select(
                's.id',
                's.student_code',
                's.full_name',
                's.date_of_birth',
                's.gender',
                's.address',
                's.parent_name',
                's.parent_phone',
                's.parent_email',
                's.class_id',
                's.status',
            )
            ->where('s.id', $id)
            ->first();

        return $student ? (array) $student : [];
    }

    /**
     * Cập nhật student. Đổi class thì sinh lại student_code theo class mới và ghi lịch sử class.
     * Trả về false nếu không tìm thấy student hoặc class, hoặc student không ở trạng thái status = 0.
     * Phải gọi trong DB transaction (khóa dòng class như insert()).
     * Khóa cả dòng student để 2 request đổi class cùng lúc không tạo ra 2 dòng lịch sử đang mở.
     *
     * @param  array<string, mixed>  $params
     */
    public function updateStudent(int $id, array $params = []): Student|false
    {
        $student = Student::query()->lockForUpdate()->find($id);
        $class = MClass::query()->where('del_flg', 0)->lockForUpdate()->find((int) ($params['class_id'] ?? 0));

        if ($student === null || (int) $student->status !== 0 || $class === null) {
            return false;
        }

        $data = [
            'full_name' => $params['full_name'],
            'date_of_birth' => $params['date_of_birth'] ?? null,
            'gender' => $params['gender'] ?? null,
            'address' => $params['address'] ?? null,
            'parent_name' => $params['parent_name'] ?? null,
            'parent_phone' => $params['parent_phone'] ?? null,
            'parent_email' => $params['parent_email'] ?? null,
            'class_id' => $class->id,
        ];

        // Giữ nguyên class thì giữ nguyên mã và không đụng đến lịch sử class
        $classChanged = (int) $student->class_id !== $class->id;

        if ($classChanged) {
            $data['student_code'] = $this->generateStudentCode($class);
        }

        $student->update($data);

        if ($classChanged) {
            $history = new StudentClassHistories;
            $history->closeCurrentHistory($student->id);
            $history->startHistory($student->id, $class);
        }

        return $student;
    }

    /**
     * Khóa dòng student đang active trước khi thêm trạng thái. Phải gọi trong DB transaction.
     * Trả về false nếu không tìm thấy hoặc student đã inactive.
     */
    public function lockActiveStudent(int $id): bool
    {
        return Student::where('id', $id)
            ->where('status', StudentStatus::Active->value)
            ->lockForUpdate()
            ->first() !== null;
    }

    /**
     * Chuyển student sang inactive (thôi học, chuyển trường, tốt nghiệp).
     */
    public function inactivateStudent(int $id): void
    {
        // Cột status không nằm trong Fillable
        Student::findOrFail($id)->forceFill(['status' => StudentStatus::Inactive->value])->save();
    }

    /**
     * 'CL' . class id . '-' . class_name . '-' . số thứ tự, vd CL2-10A2-1.
     * Số thứ tự lấy từ bộ đếm m_classes.last_student_no, chỉ tăng nên không cấp lại mã cũ.
     * Lưu student lỗi thì transaction rollback cả bộ đếm.
     */
    private function generateStudentCode(MClass $class): string
    {
        // Tăng trước rồi mới đọc: lệnh update giữ khóa dòng class đến khi commit
        DB::table('m_classes')->where('id', $class->id)->increment('last_student_no');
        $number = DB::table('m_classes')->where('id', $class->id)->value('last_student_no');

        return 'CL'.$class->id.'-'.$class->class_name.'-'.$number;
    }

    /**
     * Student status = 0 của 1 class (màn hình classes/edit): không phân trang, không sort.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getStudentsByClass(int $classId): array
    {
        return DB::table('students as s')
            ->select(
                's.id',
                's.student_code',
                's.full_name',
                's.date_of_birth',
                's.gender',
                's.address',
            )
            ->where('s.class_id', $classId)
            ->where('s.status', 0)
            ->orderBy('s.id')
            ->get()
            ->map(fn ($item) => (array) $item)
            ->all();
    }

    /**
     * Student có thuộc class và đang ở status = 0 hay không.
     */
    public function existsInClass(int $studentId, int $classId): bool
    {
        return Student::where('id', $studentId)
            ->where('class_id', $classId)
            ->where('status', 0)
            ->exists();
    }

    /**
     * Student status = 0 của 1 class, sắp xếp theo student_code tăng dần (màn hình nhập điểm): không phân trang.
     * Left join student_scores của teaching assignment hiện tại (student_score_id = null khi chưa có điểm).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getStudentsByClassOrderByCode(int $classId, int $teachingAssignmentId): array
    {
        return DB::table('students as s')
            ->leftJoin('student_scores as ss', function ($join) use ($teachingAssignmentId) {
                $join->on('ss.student_id', '=', 's.id')
                    ->where('ss.teaching_assignment_id', $teachingAssignmentId)
                    ->where('ss.del_flg', 0);
            })
            ->select('s.id', 's.student_code', 's.full_name', 's.gender', 'ss.id as student_score_id', 'ss.total_score')
            ->where('s.class_id', $classId)
            ->where('s.status', 0)
            ->orderBy('s.student_code')
            ->orderBy('s.id')
            ->get()
            ->map(fn ($item) => (array) $item)
            ->all();
    }

    /**
     * Student status = 0 của 1 class, sắp xếp theo student_code tăng dần (màn hình student_scores): không phân trang.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getStudentsByClassForScores(int $classId): array
    {
        return DB::table('students as s')
            ->select('s.id', 's.student_code', 's.full_name', 's.gender')
            ->where('s.class_id', $classId)
            ->where('s.status', 0)
            ->orderBy('s.student_code')
            ->orderBy('s.id')
            ->get()
            ->map(fn ($item) => (array) $item)
            ->all();
    }

    /**
     * Danh sách student
     *
     * @param  array<string, mixed>  $params
     */
    public function paginateListStudents(array $params, int $perPage, ?string $sortColumn = null, ?string $sortDirection = null): LengthAwarePaginator
    {
        $query = $this->listStudentsQuery();
        $query = $this->whereConditions($query, $params);
        $query = $this->sortConditions($query, $sortColumn, $sortDirection);

        return $query->paginate($perPage)->through(fn ($item) => (array) $item);
    }

    protected function listStudentsQuery(): Builder
    {
        return DB::table('students as s')
            ->leftJoin('m_classes as c', 'c.id', '=', 's.class_id')
            ->select(
                's.id',
                's.student_code',
                's.full_name',
                's.gender',
                's.address',
                's.class_id',
                's.status',
                'c.class_name',
                'c.class_code',
                'c.school_year',
            )
            ->orderBy('s.id');
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function whereConditions(Builder $query, array $params = []): Builder
    {
        foreach (['student_code', 'full_name', 'address'] as $field) {
            if (isset($params[$field]) && is_string($params[$field]) && $params[$field] !== '') {
                $query->where('s.'.$field, 'like', '%'.$params[$field].'%');
            }
        }

        if (isset($params['gender']) && is_string($params['gender']) && $params['gender'] !== '') {
            $query->where('s.gender', $params['gender']);
        }

        if (isset($params['class_id']) && filter_var($params['class_id'], FILTER_VALIDATE_INT) !== false) {
            $query->where('s.class_id', (int) $params['class_id']);
        }

        // Chỉ lọc khi chọn đúng 1 giá trị của StudentStatus, để trống là lấy toàn bộ
        if (isset($params['status']) && in_array($params['status'], ['0', '1'], true)) {
            $query->where('s.status', (int) $params['status']);
        }

        return $query;
    }

    public function sortConditions(Builder $query, ?string $column = null, ?string $direction = null): Builder
    {
        if (empty($column) || ! in_array($direction, ['asc', 'desc'], true)) {
            return $query;
        }

        $wrappedColumn = $query->getGrammar()->wrap($column);

        // NULL luôn nằm cuối, thêm s.id để thứ tự ổn định giữa các trang
        return $query->reorder()
            ->orderByRaw($wrappedColumn.' IS NULL')
            ->orderBy($column, $direction)
            ->orderBy('s.id');
    }
}
