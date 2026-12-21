<?php

namespace App\Models;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class Student extends Model
{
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
                's.del_flg',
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

        // Chỉ lọc khi chọn 0 hoặc 1, giá trị "all" lấy toàn bộ
        if (isset($params['del_flg']) && in_array($params['del_flg'], ['0', '1'], true)) {
            $query->where('s.del_flg', (int) $params['del_flg']);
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
