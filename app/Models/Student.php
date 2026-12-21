<?php

namespace App\Models;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
     * Thêm mới student, tự sinh student_code. Trả về false nếu không tìm thấy class.
     * Phải gọi trong DB transaction: dòng class bị khóa để 2 request cùng class không sinh trùng mã.
     *
     * @param  array<string, mixed>  $params
     */
    public function insert(array $params = []): Student|false
    {
        // lockForUpdate() có tác dụng bảo vệ dữ liệu trong phạm vi transaction. Trong trường hợp có 1 user khác đang tạo mới student, phải chờ user đó hoàn thành transaction mới thực hiện tác vụ này
        $class = MClass::query()->lockForUpdate()->find((int) ($params['class_id'] ?? 0));

        if ($class === null) {
            return false;
        }

        return Student::create([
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
    }

    /**
     * 'CL' . class id . '-' . class_name . '-' . (số lớn nhất đã cấp của class + 1), vd CL2-10A2-1.
     */
    private function generateStudentCode(MClass $class): string
    {
        // Tìm theo student_code
        // Gồm cả student đã xóa mềm (del_flg = 1) nên không cấp lại mã của họ.
        $lastNumber = DB::table('students')
            ->where('student_code', 'like', 'CL'.$class->id.'-%')
            ->pluck('student_code') // Chỉ lấy cột student_code
            ->map(fn (string $code) => (int) Str::afterLast($code, '-')) // Tách phần sau dấu - và chuyển thành integer.
            ->max();

        return 'CL'.$class->id.'-'.$class->class_name.'-'.($lastNumber + 1);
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
