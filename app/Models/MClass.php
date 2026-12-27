<?php

namespace App\Models;

use App\Enums\MClassGradeLevel;
use App\Enums\MClassStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MClass extends Model
{
    // Năm học bắt đầu từ tháng 8 và kéo dài đến hết tháng 8 năm sau
    private const SCHOOL_YEAR_END_MONTH = 8;

    protected $fillable = [
        'class_code',
        'class_name',
        'grade_level',
        'homeroom_teacher_id',
        'school_year',
    ];

    /**
     * Thêm mới class. homeroom_teacher_id = NULL khi chưa chọn giáo viên chủ nhiệm.
     * Trả về false nếu grade_level không hợp lệ.
     *
     * @param  array<string, mixed>  $params
     */
    public function insert(array $params = []): MClass|false
    {
        $gradeLevel = MClassGradeLevel::tryFrom((int) ($params['grade_level'] ?? 0));

        if ($gradeLevel === null) {
            return false;
        }

        return MClass::create([
            'class_code' => $params['class_code'],
            'class_name' => $params['class_name'],
            'grade_level' => $gradeLevel->value,
            'homeroom_teacher_id' => $params['homeroom_teacher_id'] ?? null,
            'school_year' => $params['school_year'],
        ]);
    }

    /**
     *
     * @return array<string, mixed>
     */
    public function getClassDetail(int $id): array
    {
        $class = DB::table('m_classes as c')
            ->leftJoin('teachers as t', 't.id', '=', 'c.homeroom_teacher_id')
            ->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->select(
                'c.id',
                'c.class_code',
                'c.class_name',
                'c.grade_level',
                'c.homeroom_teacher_id',
                'c.school_year',
                't.teacher_code',
                't.full_name',
                't.gender',
                't.phone',
                't.address',
                'u.email',
                'c.del_flg',
                'c.del_at',
                'c.del_by',
                'd.name as del_by_name',
            )
            ->leftJoin('users as d', 'd.id', '=', 'c.del_by')
            ->where('c.id', $id)
            ->first();

        return $class ? (array) $class : [];
    }

    /**
     * Thông tin class + giáo viên chủ nhiệm (chỉ lấy khi teachers.status = 0 và users.status = 0), trả [] nếu không tìm thấy.
     *
     * @return array<string, mixed>
     */
    public function getClassInfoWithHomeroomTeacher(int $id): array
    {
        $class = DB::table('m_classes as c')
            ->leftJoin('teachers as t', function ($join) {
                $join->on('t.id', '=', 'c.homeroom_teacher_id')->where('t.status', 0);
            })
            ->leftJoin('users as u', function ($join) {
                $join->on('u.id', '=', 't.user_id')->where('u.status', 0);
            })
            ->select(
                'c.id',
                'c.class_code',
                'c.class_name',
                'c.grade_level',
                'c.school_year',
                'c.status as class_status',
                DB::raw('CASE WHEN u.id IS NULL THEN NULL ELSE t.full_name END as homeroom_teacher_name'),
            )
            ->where('c.id', $id)
            ->where('c.del_flg', 0)
            ->first();

        return $class ? (array) $class : [];
    }

    /**
     *
     * @param  array<string, mixed>  $params
     */
    public function updateClass(int $id, array $params = []): MClass|false
    {
        $class = MClass::find($id);
        $gradeLevel = MClassGradeLevel::tryFrom((int) ($params['grade_level'] ?? 0));

        if (! $class || $class->del_flg || $gradeLevel === null) {
            return false;
        }

        $class->update([
            'class_code' => $params['class_code'],
            'class_name' => $params['class_name'],
            'grade_level' => $gradeLevel->value,
            'homeroom_teacher_id' => $params['homeroom_teacher_id'] ?? null,
            'school_year' => $params['school_year'],
        ]);

        return $class;
    }

    /**
     * school_year chưa kết thúc (năm học hiện tại hoặc tương lai).
     * Năm bắt đầu lấy 4 số đầu ("2026", "2026-2027"): còn hiệu lực đến hết 31/08/2027.
     * Không đọc được năm thì coi như còn hiệu lực để không xóa nhầm.
     */
    public function isSchoolYearActive(?string $schoolYear): bool
    {
        if (preg_match('/^\s*(\d{4})/', (string) $schoolYear, $matches) !== 1) {
            return true;
        }

        $end = Carbon::create((int) $matches[1] + 1, self::SCHOOL_YEAR_END_MONTH, 1)->endOfMonth();

        return now()->lte($end);
    }

    /**
     * Xóa mềm class. Trả về false nếu không tìm thấy hoặc đã bị xóa (giữ nguyên người + ngày xóa đầu tiên).
     */
    public function deleteClass(int $id, int $deletedBy): MClass|false
    {
        $class = MClass::find($id);

        if ($class === null || $class->del_flg) {
            return false;
        }

        // Các cột del_* không nằm trong Fillable, chỉ được ghi qua chức năng xóa
        $class->forceFill([
            'del_flg' => 1,
            'del_at' => now()->toDateString(),
            'del_by' => $deletedBy,
        ])->save();

        return $class;
    }

    public function paginateListClasses(array $params, int $perPage, ?string $sortColumn = null, ?string $sortDirection = null): LengthAwarePaginator
    {
        $query = $this->listClassesQuery();
        $query = $this->whereConditions($query, $params);
        $query = $this->sortConditions($query, $sortColumn, $sortDirection);

        return $query->paginate($perPage)->through(fn ($item) => (array) $item);
    }

    protected function listClassesQuery(): Builder
    {
        return DB::table('m_classes as c')
            ->select(
                'c.id',
                'c.class_code',
                'c.class_name',
                'c.grade_level',
                'c.homeroom_teacher_id',
                'c.school_year',
                'c.del_flg',
                'c.status',
                't.id as teacher_id',
                't.user_id',
                't.teacher_code',
                't.full_name',
            )
            ->leftJoin('teachers as t', 't.id', '=', 'c.homeroom_teacher_id')
            ->orderBy('c.id');
    }

    public function whereConditions($query, array $params = []): Builder
    {
        if (isset($params['class_code']) && is_string($params['class_code']) && $params['class_code'] !== '') {
            $query->where('c.class_code', 'like', '%'.$params['class_code'].'%');
        }

        if (isset($params['class_name']) && is_string($params['class_name']) && $params['class_name'] !== '') {
            $query->where('c.class_name', 'like', '%'.$params['class_name'].'%');
        }

        if (isset($params['grade_level'])) {
            $query->where('c.grade_level', (int) $params['grade_level']);
        }

        if (isset($params['school_year']) && is_string($params['school_year']) && $params['school_year'] !== '') {
            $query->where('c.school_year', 'like', '%'.$params['school_year'].'%');
        }

        if (isset($params['teacher_code']) && is_string($params['teacher_code']) && $params['teacher_code'] !== '') {
            $query->where('t.teacher_code', 'like', '%'.$params['teacher_code'].'%');
        }

        if (isset($params['full_name']) && is_string($params['full_name']) && $params['full_name'] !== '') {
            $query->where('t.full_name', 'like', '%'.$params['full_name'].'%');
        }

        return $query;
    }

    public function sortConditions($query, ?string $column = null, ?string $direction = null)
    {
        if (empty($column) || ! in_array($direction, ['asc', 'desc'], true)) {
            return $query;
        }

        $wrappedColumn = $query->getGrammar()->wrap($column);

        return $query->reorder()
            ->orderByRaw($wrappedColumn.' IS NULL')
            ->orderBy($column, $direction)
            ->orderBy('c.id');
    }

    /**
     * Option class cho select2: class chưa bị xóa, school_year là năm học hiện tại và 2 năm học trước (dạng "2026-2027"),
     * search theo class_name hoặc class_code. Truyền $gradeLevel để chỉ lấy class của khối đó.
     */
    public function paginateClassOptions(?string $keyword, int $perPage, bool $limitSchoolYear = true, ?int $gradeLevel = null): LengthAwarePaginator
    {
        // Năm học hiện tại bắt đầu từ tháng sau SCHOOL_YEAR_END_MONTH (vd T1/2027 vẫn thuộc năm học 2026-2027)
        $now = now();
        $currentStartYear = $now->month > self::SCHOOL_YEAR_END_MONTH ? $now->year : $now->year - 1;

        $query = DB::table('m_classes')
            ->select('id', 'class_name', 'class_code')
            ->where('del_flg', 0);

        if ($gradeLevel !== null) {
            $query->where('grade_level', $gradeLevel);
        }

        if ($limitSchoolYear) {
            // school_year lưu dạng "2026-2027"; giữ cả dạng cũ "2026" cho dữ liệu chưa đổi
            $schoolYears = [];
            foreach (range($currentStartYear - 2, $currentStartYear) as $year) {
                $schoolYears[] = $year.'-'.($year + 1);
                $schoolYears[] = (string) $year;
            }

            $query->whereIn('school_year', $schoolYears);
        }

        if ($keyword !== null && $keyword !== '') {
            $query->where(function (Builder $query) use ($keyword) {
                $query->where('class_name', 'like', '%'.$keyword.'%')
                    ->orWhere('class_code', 'like', '%'.$keyword.'%');
            });
        }

        return $query->orderByDesc('school_year')
            ->orderBy('class_name')
            ->orderBy('id')
            ->paginate($perPage)
            ->through(fn ($item) => $this->toClassOption($item));
    }

    /**
     * Option của 1 class (không giới hạn school_year), null nếu không tìm thấy.
     *
     * @return array{id: int, text: string}|null
     */
    public function getClassOption(int $id, bool $withDeleted = false): ?array
    {
        $query = DB::table('m_classes')->select('id', 'class_name', 'class_code')->where('id', $id);

        if (! $withDeleted) {
            $query->where('del_flg', 0);
        }

        $class = $query->first();

        return $class ? $this->toClassOption($class) : null;
    }

    /**
     * @return array{id: int, text: string}
     */
    private function toClassOption(object $class): array
    {
        return ['id' => $class->id, 'text' => $class->class_name.' ('.$class->class_code.')'];
    }

    /**
     * Lớp đang hoạt động (status = Active, chưa xóa) mà teacher đang chủ nhiệm, null nếu không có.
     *
     * @return array{id: int, class_name: string, class_code: string}|null
     */
    public function getActiveHomeroomClassByTeacher(int $teacherId): ?array
    {
        $class = DB::table('m_classes')
            ->select('id', 'class_name', 'class_code')
            ->where('homeroom_teacher_id', $teacherId)
            ->where('status', MClassStatus::Active->value)
            ->where('del_flg', 0)
            ->orderBy('id')
            ->first();

        return $class ? (array) $class : null;
    }

    public function removeHomeroomTeacher(int $user_id):bool
    {
        DB::table('m_classes')
            ->leftJoin('teachers', 'm_classes.homeroom_teacher_id', '=', 'teachers.id')
            ->where('teachers.user_id', $user_id)
            ->update([
                'm_classes.homeroom_teacher_id' => null
            ]);

        return true;
    }
}
