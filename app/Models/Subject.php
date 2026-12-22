<?php

namespace App\Models;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class Subject extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
    ];

    /**
     * Thêm mới subject.
     *
     * @param  array<string, mixed>  $params
     */
    public function insert(array $params = []): Subject
    {
        return Subject::create([
            'code' => $params['code'],
            'name' => $params['name'],
            'description' => $params['description'] ?? null,
        ]);
    }

    /**
     * Danh sách subject chưa bị xóa (del_flg = 0) cho select2 multiple ở users/create, users/edit.
     *
     * @return array<int, array{id: int, code: string, name: string}>
     */
    public function getSubjectOptions(): array
    {
        return DB::table('subjects as s')
            ->select('s.id', 's.code', 's.name')
            ->where('s.del_flg', 0)
            ->orderBy('s.name')
            ->orderBy('s.id')
            ->get()
            ->map(fn ($item) => (array) $item)
            ->all();
    }

    /**
     * Chi tiết 1 subject chưa bị xóa, trả [] nếu không tìm thấy.
     *
     * @return array<string, mixed>
     */
    public function getSubjectDetail(int $id): array
    {
        $subject = DB::table('subjects as s')
            ->select('s.id', 's.code', 's.name', 's.description')
            ->where('s.id', $id)
            ->where('s.del_flg', 0)
            ->first();

        return $subject ? (array) $subject : [];
    }

    /**
     * Cập nhật subject. Trả về false nếu không tìm thấy hoặc đã bị xóa.
     *
     * @param  array<string, mixed>  $params
     */
    public function updateSubject(int $id, array $params = []): Subject|false
    {
        $subject = Subject::find($id);

        if ($subject === null || $subject->del_flg) {
            return false;
        }

        $subject->update([
            'code' => $params['code'],
            'name' => $params['name'],
            'description' => $params['description'] ?? null,
        ]);

        return $subject;
    }

    /**
     * Xóa mềm subject. Trả về false nếu không tìm thấy hoặc đã bị xóa (giữ nguyên người + ngày xóa đầu tiên).
     */
    public function deleteSubject(int $id, int $deletedBy): Subject|false
    {
        $subject = Subject::find($id);

        if ($subject === null || $subject->del_flg) {
            return false;
        }

        // Các cột del_* không nằm trong Fillable, chỉ được ghi qua chức năng xóa
        $subject->forceFill([
            'del_flg' => 1,
            'del_at' => now()->toDateString(),
            'del_by' => $deletedBy,
        ])->save();

        return $subject;
    }

    /**
     * Option subject cho select2: subject chưa bị xóa, search theo name hoặc code.
     */
    public function paginateSubjectOptions(?string $keyword, int $perPage): LengthAwarePaginator
    {
        $query = DB::table('subjects')
            ->select('id', 'name')
            ->where('del_flg', 0);

        if ($keyword !== null && $keyword !== '') {
            $query->where(function (Builder $query) use ($keyword) {
                $query->where('name', 'like', '%'.$keyword.'%')
                    ->orWhere('code', 'like', '%'.$keyword.'%');
            });
        }

        return $query->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->through(fn ($item) => ['id' => $item->id, 'text' => $item->name]);
    }

    /**
     * Option của 1 subject chưa bị xóa, null nếu không tìm thấy.
     *
     * @return array{id: int, text: string}|null
     */
    public function getSubjectOption(int $id): ?array
    {
        $subject = DB::table('subjects')->select('id', 'name')->where('id', $id)->where('del_flg', 0)->first();

        return $subject ? ['id' => $subject->id, 'text' => $subject->name] : null;
    }

    /**
     * Danh sách subject chưa bị xóa.
     *
     * @param  array<string, mixed>  $params
     */
    public function paginateListSubjects(array $params, int $perPage, ?string $sortColumn = null, ?string $sortDirection = null): LengthAwarePaginator
    {
        $query = $this->listSubjectsQuery();
        $query = $this->whereConditions($query, $params);
        $query = $this->sortConditions($query, $sortColumn, $sortDirection);

        return $query->paginate($perPage)->through(fn ($item) => (array) $item);
    }

    protected function listSubjectsQuery(): Builder
    {
        return DB::table('subjects as s')
            ->select('s.id', 's.code', 's.name', 's.description')
            ->where('s.del_flg', 0)
            ->orderBy('s.id');
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function whereConditions(Builder $query, array $params = []): Builder
    {
        foreach (['code', 'name', 'description'] as $field) {
            if (isset($params[$field]) && is_string($params[$field]) && $params[$field] !== '') {
                $query->where('s.'.$field, 'like', '%'.$params[$field].'%');
            }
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
