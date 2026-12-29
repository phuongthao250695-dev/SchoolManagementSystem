<?php

namespace App\Models;

use App\Enums\TeacherStatus;
use App\Enums\UserStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Teacher extends Model
{
    protected $fillable = [
        'user_id',
        'teacher_code',
        'full_name',
        'date_of_birth',
        'gender',
        'phone',
        'address',
        'employment_date',
        'resignation_date',
        'status',
        'subjects',
    ];

    public function user(): BelongsTo
    {
        return $this->BelongsTo(User::class);
    }

    public function insert($user_id = '', $user_name = '', $params = [])
    {
        if (empty($user_id)) {
            return false;
        }

        $teacher = Teacher::create([
            'user_id' => $user_id,
            // Mã tạm vì cột bắt buộc có giá trị và unique, đổi thành id ngay bên dưới
            'teacher_code' => Str::random(20),
            'full_name' => $user_name,
            'date_of_birth' => $params['date_of_birth'] ?? null,
            'gender' => $params['gender'] ?? null,
            'address' => $params['address'] ?? null,
            'phone' => $params['phone'] ?? null,
            'employment_date' => $params['employment_date'] ?? null,
            'resignation_date' => $params['resignation_date'] ?? null,
            'status' => TeacherStatus::tryFrom((int) ($params['teacher_status'] ?? 0))?->value ?? TeacherStatus::Working->value,
            'subjects' => $this->encodeSubjects($params['subjects'] ?? []),
        ]);

        // teacher_code = id: database cấp id không trùng nên hai người thêm cùng lúc không trùng mã.
        // Nơi gọi phải bọc transaction để mã tạm không lộ ra ngoài.
        $teacher->update(['teacher_code' => (string) $teacher->id]);

        return $teacher;
    }

    /**
     * Lấy teacher theo teachers.id với điều kiện đang công tác (teachers.status = 0), null nếu không có.
     */
    public function getWorkingTeacherById(int $id): ?Teacher
    {
        return Teacher::where('id', $id)->where('status', TeacherStatus::Working->value)->first();
    }

    /**
     * Lấy teacher theo users.id (quan hệ 1-1 qua teachers.user_id).
     */
    public function getByUserId($user_id = ''): ?Teacher
    {
        if (empty($user_id)) {
            return null;
        }

        return Teacher::where('user_id', $user_id)->first();
    }

    /**
     * Cập nhật teacher theo users.id. full_name luôn lấy theo users.name.
     * teacher_code không cập nhật (ô nhập đang disabled, mã được sinh khi insert).
     */
    public function updateByUserId($user_id = '', $user_name = '', $params = []): bool
    {
        $teacher = $this->getByUserId($user_id);

        if (!$teacher) {
            return false;
        }

        $data = [
            'full_name' => $user_name,
            'date_of_birth' => $params['date_of_birth'] ?? null,
            'gender' => $params['gender'] ?? null,
            'address' => $params['address'] ?? null,
            'phone' => $params['phone'] ?? null,
            'employment_date' => $params['employment_date'],
            'resignation_date' => $params['resignation_date'] ?? null,
            'subjects' => $this->encodeSubjects($params['subjects'] ?? []),
        ];

        // Có gửi teacher_status thì cập nhật trạng thái công tác, không gửi thì giữ nguyên
        if (isset($params['teacher_status'])) {
            $status = TeacherStatus::tryFrom((int) $params['teacher_status']);

            if (!$status) {
                return false;
            }

            $data['status'] = $status->value;
        }

        return $teacher->update($data);
    }

    /**
     * Cho teacher nghỉ việc: status = Resigned, resignation_date = hôm nay. Trả về false nếu không tìm thấy.
     */
    public function resign(int $teacherId): bool
    {
        $teacher = Teacher::find($teacherId);

        if (!$teacher) {
            return false;
        }

        return $teacher->update([
            'status' => TeacherStatus::Resigned->value,
            'resignation_date' => now()->toDateString(),
        ]);
    }

    /**
     * Cập nhật teacher từ màn hình profile: chỉ đổi full_name, date_of_birth, gender, phone, address.
     * Không đụng tới teacher_code, employment_date, resignation_date, subjects.
     *
     * @param  array<string, mixed>  $params
     */
    public function updateProfileByUserId($user_id = '', $user_name = '', $params = []): bool
    {
        $teacher = $this->getByUserId($user_id);

        if (!$teacher) {
            return false;
        }

        return $teacher->update([
            'full_name' => $user_name,
            'date_of_birth' => $params['date_of_birth'] ?? null,
            'gender' => $params['gender'] ?? null,
            'address' => $params['address'] ?? null,
            'phone' => $params['phone'] ?? null,
        ]);
    }

    /**
     * Chuyển danh sách subject id (select2 multiple gửi xuống) thành chuỗi lưu vào teachers.subjects, vd ["1","2"].
     * Không chọn subject nào thì lưu NULL.
     *
     * @param  array<int, int|string>  $subjects
     */
    public function encodeSubjects(array $subjects = []): ?string
    {
        $subjects = array_values(array_unique(array_map('strval', $subjects)));

        return $subjects === [] ? null : json_encode($subjects);
    }

    /**
     * Chuyển chuỗi teachers.subjects (vd ["1","2"]) thành mảng subject id.
     *
     * @return array<int, string>
     */
    public function decodeSubjects(?string $subjects = null): array
    {
        $decoded = $subjects ? json_decode($subjects, true) : [];

        return is_array($decoded) ? array_map('strval', $decoded) : [];
    }

    /**
     * Base query: teachers JOIN users, chỉ lấy teacher có user đang active (users.status = 0).
     */
    protected function activeTeachersQuery(): Builder
    {
        return DB::table('teachers as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->where('u.status', UserStatus::active->value);
    }

    /**
     * Điều kiện search theo teachers.full_name hoặc teachers.teacher_code.
     */
    protected function whereKeyword(Builder $query, ?string $keyword = null): Builder
    {
        if (is_string($keyword) && $keyword !== '') {
            $query->where(function (Builder $q) use ($keyword) {
                $q->where('t.full_name', 'like', '%' . $keyword . '%')
                    ->orWhere('t.teacher_code', 'like', '%' . $keyword . '%');
            });
        }

        return $query;
    }

    /**
     * Danh sách option teacher cho select2 (load bằng AJAX, có phân trang).
     */
    public function paginateTeacherOptions(?string $keyword, int $perPage): LengthAwarePaginator
    {
        $query = $this->activeTeachersQuery()
            ->select('t.id', 't.teacher_code', 't.full_name')
            ->orderBy('t.full_name')
            ->orderBy('t.id');

        $query = $this->whereKeyword($query, $keyword);

        return $query->paginate($perPage)->through(fn ($item) => (array) $item);
    }

    /**
     * Điều kiện teacher có dạy subject: teachers.subjects lưu chuỗi JSON các subject id, vd ["1","12"].
     */
    protected function whereSubject(Builder $query, int $subjectId): Builder
    {
        return $query->where('t.subjects', 'like', '%"' . $subjectId . '"%');
    }

    /**
     * Option teacher cho select2 theo subject (màn hình teaching-assignments/edit):
     * teacher có user đang active và có dạy subject. Text là full_name, không có thì lấy users.name.
     */
    public function paginateTeacherOptionsBySubject(?string $keyword, int $perPage, int $subjectId): LengthAwarePaginator
    {
        $query = $this->activeTeachersQuery()
            ->selectRaw('t.id, COALESCE(t.full_name, u.name) as text')
            ->orderByRaw('COALESCE(t.full_name, u.name)')
            ->orderBy('t.id');

        $query = $this->whereSubject($query, $subjectId);
        $query = $this->whereKeyword($query, $keyword);

        return $query->paginate($perPage)->through(fn ($item) => ['id' => $item->id, 'text' => $item->text]);
    }

    /**
     * Teacher có user đang active và có dạy subject hay không.
     */
    public function canTeachSubject(int $teacherId, int $subjectId): bool
    {
        return $this->whereSubject($this->activeTeachersQuery(), $subjectId)->where('t.id', $teacherId)->exists();
    }

    /**
     * Option của 1 teacher có user đang active, null nếu không tìm thấy.
     *
     * @return array{id: int, text: string}|null
     */
    public function getTeacherOption(int $id): ?array
    {
        $teacher = $this->activeTeachersQuery()->select('t.id', 't.full_name')->where('t.id', $id)->first();

        return $teacher ? ['id' => $teacher->id, 'text' => $teacher->full_name] : null;
    }

    /**
     * Danh sách teacher để chọn giáo viên chủ nhiệm (màn hình classes/create).
     * LEFT JOIN m_classes: class_id khác NULL nghĩa là teacher đã được phân công chủ nhiệm.
     * Không sort theo cột (thứ tự cố định theo teachers.id).
     *
     * @param  array<string, mixed>  $params  keyword, teacher_id
     */
    public function paginateHomeroomTeachers(array $params, int $perPage): LengthAwarePaginator
    {
        $query = $this->activeTeachersQuery()
            ->leftJoin('m_classes as c', 'c.homeroom_teacher_id', '=', 't.id')
            ->select(
                't.id',
                't.teacher_code',
                't.full_name',
                't.gender',
                't.phone',
                't.address',
                'u.email',
                'c.id as class_id',
                'c.class_name',
            )
            ->orderBy('t.id');

        $query = $this->whereKeyword($query, $params['keyword'] ?? null);

        // Teacher được chọn ở select2
        if (isset($params['teacher_id']) && $params['teacher_id'] !== '') {
            $query->where('t.id', (int) $params['teacher_id']);
        }

        return $query->paginate($perPage)->through(fn ($item) => (array) $item);
    }
}
