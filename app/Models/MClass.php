<?php

namespace App\Models;

use App\Enums\MClassGradeLevel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class MClass extends Model
{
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
