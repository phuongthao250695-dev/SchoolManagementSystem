<?php

namespace App\Models;

use App\Enums\SemesterStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class Semester extends Model
{
    // status không nằm trong Fillable, chỉ được đổi qua chức năng Inactive
    protected $fillable = [
        'name',
        'school_year',
        'start_date',
        'end_date',
    ];

    protected $attributes = ['status' => 0];

    /**
     * Thêm mới semester.
     *
     * @param  array<string, mixed>  $params
     */
    public function insert(array $params = []): Semester
    {
        return Semester::create([
            'name' => $params['name'],
            'school_year' => $params['school_year'],
            'start_date' => $params['start_date'],
            'end_date' => $params['end_date'],
        ]);
    }

    /**
     * Chi tiết 1 semester, trả [] nếu không tìm thấy.
     *
     * @return array<string, mixed>
     */
    public function getSemesterDetail(int $id): array
    {
        $semester = DB::table('semesters as s')
            ->select('s.id', 's.name', 's.school_year', 's.start_date', 's.end_date')
            ->where('s.id', $id)
            ->first();

        return $semester ? (array) $semester : [];
    }

    /**
     * Cập nhật semester. Trả về false nếu không tìm thấy.
     *
     * @param  array<string, mixed>  $params
     */
    public function updateSemester(int $id, array $params = []): Semester|false
    {
        $semester = Semester::find($id);

        if ($semester === null) {
            return false;
        }

        $semester->update([
            'name' => $params['name'],
            'school_year' => $params['school_year'],
            'start_date' => $params['start_date'],
            'end_date' => $params['end_date'],
        ]);

        return $semester;
    }

    /**
     * Chuyển semester sang Inactive. Trả về false nếu không tìm thấy hoặc đã Inactive.
     */
    public function inactiveSemester(int $id): Semester|false
    {
        $semester = Semester::find($id);

        if ($semester === null || (int) $semester->status !== SemesterStatus::Active->value) {
            return false;
        }

        $semester->forceFill(['status' => SemesterStatus::Inactive->value])->save();

        return $semester;
    }

    /**
     * Option semester cho select2: semester Active (status = 0), search theo name hoặc school_year.
     */
    public function paginateSemesterOptions(?string $keyword, int $perPage, SemesterStatus $status = SemesterStatus::Active): LengthAwarePaginator
    {
        $query = DB::table('semesters')
            ->select('id', 'name', 'school_year')
            ->where('status', $status->value);

        if ($keyword !== null && $keyword !== '') {
            $query->where(function (Builder $query) use ($keyword) {
                $query->where('name', 'like', '%'.$keyword.'%')
                    ->orWhere('school_year', 'like', '%'.$keyword.'%');
            });
        }

        return $query->orderByDesc('start_date')
            ->orderBy('id')
            ->paginate($perPage)
            ->through(fn ($item) => $this->toSemesterOption($item));
    }

    /**
     * Option của 1 semester Active, null nếu không tìm thấy.
     *
     * @return array{id: int, text: string}|null
     */
    public function getSemesterOption(int $id, SemesterStatus $status = SemesterStatus::Active): ?array
    {
        $semester = DB::table('semesters')
            ->select('id', 'name', 'school_year')
            ->where('id', $id)
            ->where('status', $status->value)
            ->first();

        return $semester ? $this->toSemesterOption($semester) : null;
    }

    /**
     * Option của semester Active đang diễn ra (start_date <= hôm nay <= end_date), null nếu không có.
     *
     * @return array{id: int, text: string}|null
     */
    public function getCurrentSemesterOption(): ?array
    {
        $today = now()->toDateString();

        $semester = DB::table('semesters')
            ->select('id', 'name', 'school_year')
            ->where('status', SemesterStatus::Active->value)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderByDesc('start_date')
            ->orderBy('id')
            ->first();

        return $semester ? $this->toSemesterOption($semester) : null;
    }

    /**
     * Các semester thuộc 1 năm học (mới nhất trước), dùng cho select ở màn hình student_scores.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSemestersBySchoolYear(string $schoolYear): array
    {
        return DB::table('semesters as s')
            ->select('s.id', 's.name', 's.school_year', 's.start_date', 's.end_date')
            ->where('s.school_year', $schoolYear)
            ->orderByDesc('s.start_date')
            ->orderBy('s.id')
            ->get()
            ->map(fn ($item) => (array) $item)
            ->all();
    }

    /**
     * @return array{id: int, text: string}
     */
    private function toSemesterOption(object $semester): array
    {
        return ['id' => $semester->id, 'text' => $semester->name.' ('.$semester->school_year.')'];
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateListSemesters(array $params, int $perPage, ?string $sortColumn = null, ?string $sortDirection = null): LengthAwarePaginator
    {
        $query = $this->listSemestersQuery();
        $query = $this->whereConditions($query, $params);
        $query = $this->sortConditions($query, $sortColumn, $sortDirection);

        return $query->paginate($perPage)->through(fn ($item) => (array) $item);
    }

    protected function listSemestersQuery(): Builder
    {
        return DB::table('semesters as s')
            ->select('s.id', 's.name', 's.school_year', 's.start_date', 's.end_date', 's.status')
            ->orderBy('s.id');
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function whereConditions(Builder $query, array $params = []): Builder
    {
        foreach (['name', 'school_year'] as $field) {
            if (isset($params[$field]) && is_string($params[$field]) && $params[$field] !== '') {
                $query->where('s.'.$field, 'like', '%'.$params[$field].'%');
            }
        }

        foreach (['start_date', 'end_date'] as $field) {
            if (isset($params[$field]) && is_string($params[$field]) && $params[$field] !== '') {
                $query->whereDate('s.'.$field, $params[$field]);
            }
        }

        // So sánh với '' vì status 0 (Active) vẫn là điều kiện hợp lệ
        if (isset($params['status']) && is_string($params['status']) && $params['status'] !== '') {
            $query->where('s.status', $params['status']);
        }

        return $query;
    }

    public function sortConditions(Builder $query, ?string $column = null, ?string $direction = null): Builder
    {
        if (empty($column) || ! in_array($direction, ['asc', 'desc'], true)) {
            return $query;
        }

        // Các cột sort đều NOT NULL, thêm s.id để thứ tự ổn định giữa các trang
        return $query->reorder()
            ->orderBy($column, $direction)
            ->orderBy('s.id');
    }
}
