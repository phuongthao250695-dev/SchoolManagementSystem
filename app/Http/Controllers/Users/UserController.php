<?php

namespace App\Http\Controllers\Users;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Teacher;
use App\Models\TeacherWorkHistory;
use App\Models\MClass;
use App\Models\TeachingAssignment;
use App\Models\ClassTeacherAssignment;
use App\Models\Subject;
use App\Models\SearchHistory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\CreateUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Events\UserRegistered;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class UserController extends Controller
{
    protected $users;

    private const SORTABLE_COLUMNS = [
        'name'             => 'u.name',
        'email'            => 'u.email',
        'role'             => 'u.role',
        'status'           => 'u.status',
        'teacher_code'     => 't.teacher_code',
        'employment_date'  => 't.employment_date',
    ];

    public function __construct()
    {
        $this->users = new User();
    }
    /**
     * List user
     */
    public function index(Request $request): View|RedirectResponse
    {
        // search conditions
        $searchHistory = new SearchHistory();
        $params = $searchHistory->getSearchConditions(request()->route()->getName());
        $users = $this->paginateUsers($params, $request);

        // ?page vượt quá trang cuối -> về trang cuối
        if ($redirect = $this->redirectIfPageOutOfRange($users)) {
            return $redirect;
        }

        return view('users.index', [
            'search' => $params,
            'users' => $users,
        ]);
    }
    /**
     * search user (AJAX)
     */
    public function search(Request $request): JsonResponse
    {
        $params = $request->post();

        try {
            $searchHistory = new SearchHistory();
            $searchHistory->saveSearchConditions('users', $params);
            $users = $this->paginateUsers($params, $request);

            return response()->json([
                'success' => true,
                'total'   => $users->total(),
                'message' => $users->total() === 0 ? 'No users found.' : null,
                'url'     => $users->url(1),
                'html'    => view('users.partials.user-list', ['users' => $users])->render(),
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => __('custom.error_processing'),
            ], 500);
        }
    }

    /**
     * Lấy danh sách user có phân trang.
     *
     * @param  array<string, mixed>  $params
     */
    private function paginateUsers(array $params, Request $request): LengthAwarePaginator
    {
        $perPage = $this->resolvePerPage($request);
        $sort = $this->resolveSort($request, self::SORTABLE_COLUMNS);

        return $this->users->paginateListUser($params, $perPage, $sort['column'], $sort['direction'])
            ->withPath(route('users'))
            ->appends($this->paginationQuery($params, $perPage) + $this->sortQuery($sort));
    }

    /**
     * Create User View
     */
    public function create(Request $request): View
    {
        return view('users.create', [
            'subjectOptions' => (new Subject())->getSubjectOptions(),
        ]);
    }

    public function store(CreateUserRequest $request): RedirectResponse
    {
        DB::beginTransaction();

        try {
            $res = $this->users->insert($request->post());

            if ($res === false || !isset($res['user'])) {
                throw new InvalidArgumentException('Unable to create user.');
            }

            $user = $res['user'];
            $password = $res['password'] ?? '';
            $teacher = new Teacher();
            $res = $teacher->insert($user->id, $user->name, $request->post());

            if ($res === false) {
                throw new InvalidArgumentException('Unable to create teacher.');
            }

            // Lịch sử công tác đầu tiên: position lưu là value của custom.positions, start_date = hôm nay
            (new TeacherWorkHistory())->insert([
                'teacher_id' => $res->id,
                'teacher_code' => $res->teacher_code,
                'position' => __('custom.positions')[$request->input('position')],
                'description' => $request->input('description'),
                'start_date' => now()->toDateString(),
            ]);

            DB::commit();

            // sent email to new user
            event(new UserRegistered($user, $password));

            return redirect()->route('users')->with('status', 'User created successfully.');

        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('users/create')->withInput()->with('error', $e->getMessage());

        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('users/create')->withInput()->with('error', __('custom.error_processing'));
        }
    }

    /**
     * Create User View
     */
    public function edit(Request $request): View|RedirectResponse
    {
        $request->validate([
            'id' => 'required|integer',
        ]);

        $id = $request->input('id');

        // get user Infomation
        $user = $this->users->getUserDetail($id);

        if (empty($user)) {
            return redirect()->route('users')->with('error', 'User not found.');
        }

        // subjects: chuỗi teachers.subjects -> mảng id đang chọn cho select2 multiple
        $user['selectedSubjects'] = (new Teacher())->decodeSubjects($user['subjects'] ?? null);
        $user['subjectOptions'] = (new Subject())->getSubjectOptions();

        return view('users.edit', $user);
    }

    /**
     * Update user + teacher (chưa có teacher thì insert mới)
     */
    public function update(UpdateUserRequest $request): RedirectResponse
    {
        $id = (int) $request->input('id');
        $params = $request->validated();

        DB::beginTransaction();

        try {
            $user = $this->users->updateUser($id, $params);

            if ($user === false) {
                throw new InvalidArgumentException('Unable to update user.');
            }

            // teachers.full_name = users.name, tìm teacher theo users.id
            $teacher = new Teacher();

            if ($teacher->getByUserId($user->id)) {
                $res = $teacher->updateByUserId($user->id, $user->name, $params);
            } else {
                $res = $teacher->insert($user->id, $user->name, $params);
            }

            if ($res === false) {
                throw new InvalidArgumentException('Unable to update teacher.');
            }

            DB::commit();

            return redirect()->route('users')->with('status', 'User updated successfully.');

        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('users/edit', ['id' => $id])->withInput()->with('error', $e->getMessage());

        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('users/edit', ['id' => $id])->withInput()->with('error', __('custom.error_processing'));
        }
    }

    /**
     * Inactive user + teacher. Không cho tự inactive chính mình, hoặc khi teacher đang chủ nhiệm lớp
     * hay đang được phân công giảng dạy.
     */
    public function inactive(Request $request): RedirectResponse
    {
        $request->validate([
            'id' => 'required|integer',
        ]);

        $id = (int) $request->input('id');

        DB::beginTransaction();

        try {
            // Không cho admin tự inactive tài khoản đang đăng nhập
            if ($id === (int) $request->user()->id) {
                throw new InvalidArgumentException(__('custom.user_inactive_self'));
            }

            $teacher = (new Teacher())->getByUserId($id);

            if ($teacher) {
                // Đang chủ nhiệm lớp
                $class = (new MClass())->getActiveHomeroomClassByTeacher($teacher->id);

                if ($class) {
                    throw new InvalidArgumentException(__('custom.user_inactive_homeroom', [
                        'class_name' => $class['class_name'],
                        'class_code' => $class['class_code'],
                    ]));
                }

                // Đang được phân công giảng dạy
                if ((new TeachingAssignment())->hasActiveAssignmentByTeacher($teacher->id)) {
                    throw new InvalidArgumentException(__('custom.user_inactive_teaching'));
                }

                (new ClassTeacherAssignment())->endByTeacher($teacher->id);
                (new TeacherWorkHistory())->endAllByTeacher($teacher->id, __('custom.user_inactive_work_history_description'));

                if ((new Teacher())->resign($teacher->id) === false) {
                    throw new InvalidArgumentException('Unable to update teacher.');
                }
            }

            if ($this->users->inactiveUser($id) === false) {
                throw new InvalidArgumentException('Unable to inactive user.');
            }

            DB::commit();

            return redirect()->route('users')->with('status', __('custom.user_inactive_success'));

        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('users/edit', ['id' => $id])->with('error', $e->getMessage());

        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('users/edit', ['id' => $id])->with('error', __('custom.error_processing'));
        }
    }

    // Đã bỏ chức năng xóa user ở màn hình /users (route users/delete đã xóa).
    // /**
    //  * Xóa user (xóa logic: users.status = 1 inactive).
    //  * Xong quay về danh sách trang 1, giữ per_page + sort; điều kiện search lấy lại từ search_histories.
    //  */
    // public function delete(Request $request): RedirectResponse
    // {
    //     $request->validate([
    //         'id' => 'required|integer',
    //     ]);
    //
    //     $id = (int) $request->input('id');
    //     $sort = $this->resolveSort($request, self::SORTABLE_COLUMNS);
    //     $redirectQuery = $this->paginationQuery([], $this->resolvePerPage($request)) + $this->sortQuery($sort);
    //
    //     // Không cho admin tự xóa tài khoản đang đăng nhập
    //     if ($id === (int) $request->user()->id) {
    //         return redirect()->route('users', $redirectQuery)->with('error', 'You cannot delete your own account.');
    //     }
    //
    //     try {
    //         $user = $this->users->deleteUser($id);
    //
    //         if ($user === false) {
    //             throw new InvalidArgumentException('User not found.');
    //         }
    //
    //         Log::info('User deleted (status = inactive).', [
    //             'user_id'    => $user->id,
    //             'deleted_by' => $request->user()->id,
    //         ]);
    //
    //         return redirect()->route('users', $redirectQuery)->with('status', 'User deleted successfully.');
    //
    //     } catch (InvalidArgumentException $e) {
    //         report($e);
    //
    //         return redirect()->route('users', $redirectQuery)->with('error', $e->getMessage());
    //
    //     } catch (Throwable $e) {
    //         report($e);
    //
    //         return redirect()->route('users', $redirectQuery)->with('error', __('custom.error_processing'));
    //     }
    // }

}
