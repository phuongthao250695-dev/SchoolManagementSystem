<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Crypt;


/**
 * Lưu ý bảo mật: "role" KHÔNG nằm trong Fillable.
 * Nếu cho phép mass assignment, kẻ tấn công có thể gửi thêm
 * role=admin trong form đăng ký và tự nâng quyền.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Giá trị mặc định khi tạo model mới (khớp với default trong migration).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'user',
    ];

    // Casts trong Laravel Eloquent Model là cơ chế tự động ép kiểu (chuyển đổi) dữ liệu của các thuộc tính (attribute) sang kiểu dữ liệu mong muốn khi đọc ra hoặc lưu vào database
    #[\Override]
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => 'boolean',
        ];
    }

    #[\NoDiscard('Kết quả kiểm tra quyền phải được dùng trong điều kiện.')]
    public function hasRole(UserRole $role): bool
    {
        return $this->role === $role;
    }

    #[\NoDiscard('Kết quả kiểm tra quyền phải được dùng trong điều kiện.')]
    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin);
    }

    public function teacher(): bool
    {
        return $this->hasOne(Teacher::class);
    }

    /**
     * Danh sách user có phân trang + điều kiện tìm kiếm.
     *
     * @param  array<string, mixed>  $params  name, email, role, status, teacher_code, employment_date
     * @param  string|null  $sortColumn  cột đã qua whitelist ở Controller (vd: u.name, t.teacher_code)
     * @param  string|null  $sortDirection  asc | desc
     */
    public function paginateListUser(array $params, int $perPage, ?string $sortColumn = null, ?string $sortDirection = null): LengthAwarePaginator
    {
        $query = $this->listUserQuery();
        $query = $this->whereConditions($query, $params);
        $query = $this->sortConditions($query, $sortColumn, $sortDirection);
        return $query->paginate($perPage)->through(fn ($item) => (array) $item);
    }

    /**
     * Query gốc của danh sách user (dùng chung cho list, search, paginate).
     */
    protected function listUserQuery(): Builder
    {
        return DB::table('users as u')
            ->select(
                'u.id',
                'u.name',
                'u.email',
                'u.role',
                'u.status',
                't.id as teacher_id',
                't.user_id',
                't.teacher_code',
                't.full_name',
                't.date_of_birth',
                't.gender',
                't.phone',
                't.address',
                't.employment_date',
                't.resignation_date'
            )
            ->leftJoin('teachers as t', 'u.id', '=', 't.user_id')
            ->where('u.status', 0)
            ->orderBy('u.id');
    }

    public function getListUser(): array
    {
        return $this->listUserQuery()->get()->map(fn($item) => (array) $item)->toArray();
    }

    public function searchListUser(array $params = []): array
    {
        $query = $this->listUserQuery();
        $query = $this->whereConditions($query, $params);

        $data = $query->get()->map(fn($item) => (array) $item)->toArray();

        return $data;

    }

    public function whereConditions($query, array $params = []): Builder
    {
        if (isset($params['name']) && is_string($params['name']) && $params['name'] !== '') {
            $query->where('u.name', 'like', '%' . $params['name'] . '%');
        }

        if (isset($params['email']) && is_string($params['email']) && $params['email'] !== '') {
            $query->where('u.email', 'like', '%' . $params['email'] . '%');
        }

        if (isset($params['role']) && is_string($params['role']) && $params['role'] !== '') {
            $query->where('u.role', $params['role']);
        }

        if (isset($params['status'])) {
            $query->where('u.status', (int) $params['status']);
        }

        if (isset($params['teacher_code']) && is_string($params['teacher_code']) && $params['teacher_code'] !== '') {
            $query->where('t.teacher_code', 'like', '%' . $params['teacher_code'] . '%');
        }

        if (isset($params['employment_date']) && is_string($params['employment_date']) && $params['employment_date'] !== '') {
            $query->whereDate('t.employment_date', $params['employment_date']);
        }

        return $query;
    }

    public function sortConditions($query, ?string $column = null, ?string $direction = null)
    {
        if (empty($column) || !in_array($direction, ['asc', 'desc'], true)) {
            return $query;
        }

        $wrappedColumn = $query->getGrammar()->wrap($column);

        return $query->reorder()
            ->orderByRaw($wrappedColumn . ' IS NULL')
            ->orderBy($column, $direction)
            ->orderBy('u.id');
    }

    public function insert($params = []):array
    {
        $role = UserRole::tryFrom($params['role']);

        if (!$role) {
            return false;
        }

        // $password = Str::password(12);
        // $password = config('custom.encrypt_user_password');
        $password = $this->generatePassword();

        $user = User::create([
            'name' => $params['name'],
            'email' => $params['email'],
            'role' => $role->value,
            'password' => $password,
        ]);

        return [
            'user' => $user,
            'password' => $password,
        ];
    }

    /**
     * Cập nhật thông tin tài khoản (name, email, role, status).
     *
     * @param  array<string, mixed>  $params  name, email, role, status
     */
    public function updateUser(int $id, array $params = []): User|false
    {
        $role = UserRole::tryFrom((string) ($params['role'] ?? ''));
        $status = UserStatus::tryFrom((int) ($params['status'] ?? -1));
        $user = User::find($id);

        if (!$role || !$status || !$user) {
            return false;
        }

        // forceFill : gán giá trị cho các thuộc tính của Model mà không kiểm tra $fillable hoặc $guarded.
        $user->update([
            'name' => $params['name'],
            'email' => $params['email'],
            'role' => $role->value,
            'status' => $status->value,
        ]);

        return $user;
    }

    /**
     * Cập nhật profile của chính user đang đăng nhập (name, email, password).
     * role và status không được đổi ở đây. Password để trống thì giữ nguyên.
     *
     * @param  array<string, mixed>  $params  name, email, password
     */
    public function updateProfile(int $id, array $params = []): User|false
    {
        $user = User::find($id);

        if (!$user) {
            return false;
        }

        $data = [
            'name' => $params['name'],
            'email' => $params['email'],
        ];

        // password đã được cast "hashed" nên không gọi Hash::make()
        if (!empty($params['password'])) {
            $data['password'] = $params['password'];
        }

        $user->update($data);

        return $user;
    }

    // Đã comment: deleteUser() chỉ được UserController::delete() gọi, chức năng này đã bỏ.
    // /**
    //  * Xóa user (xóa logic): chuyển users.status sang inactive.
    //  * Trả về false nếu không tìm thấy user hoặc user đã inactive.
    //  */
    // public function deleteUser(int $id): User|false
    // {
    //     $user = User::where('id', $id)
    //         ->where('status', UserStatus::active->value)
    //         ->first();
    //
    //     if (!$user) {
    //         return false;
    //     }
    //
    //     // status không nằm trong Fillable -> dùng forceFill, nếu dùng update() giá trị sẽ bị bỏ qua
    //     $user->forceFill(['status' => UserStatus::inactive->value])->save();
    //
    //     // xóa giáo viên chủ nhiệm
    //     $class = new MClass();
    //     $class->removeHomeroomTeacher($user->id);
    //
    //     return $user;
    // }

    /**
     * Inactive user: users.status = inactive. Trả về false nếu không tìm thấy user đang active.
     */
    public function inactiveUser(int $id): User|false
    {
        $user = User::where('id', $id)->where('status', UserStatus::active->value)->first();

        if (!$user) {
            return false;
        }

        // status không nằm trong Fillable -> dùng forceFill, update() sẽ bỏ qua giá trị
        $user->forceFill(['status' => UserStatus::inactive->value])->save();

        return $user;
    }

    public function generatePassword():string
    {
        return Str::password(
            length: 8,
            letters: true,
            numbers: true,
            symbols: false,
            spaces: false
        );
    }

    public function getUser(int $id):array
    {
        $user = DB::table('user')
            ->where('id', $id)
            ->where('status', 0)
            ->first();
        $user = $user ? (array) $user : [];

        return $user;
    }

    public function getUserDetail(int $id):array
    {
        $user = DB::table('users as u')
            ->leftJoin('teachers as t', 'u.id', '=', 't.user_id')
            ->where('u.id', $id)
            ->where('u.status', 0)
            ->select(
                'u.id',
                'u.name',
                'u.email',
                'u.role',
                'u.status',
                't.id as teacher_id',
                't.user_id',
                't.teacher_code',
                't.full_name',
                't.date_of_birth',
                't.gender',
                't.phone',
                't.address',
                't.employment_date',
                't.resignation_date',
                't.status as teacher_status',
                't.subjects'
            )
            ->first();

        return $user ? (array) $user : [];
    }
}
