<?php

namespace App\Http\Controllers\Classes;

use App\Http\Controllers\Controller;
use App\Http\Requests\Classes\CreateMClassRequest;
use App\Http\Requests\Classes\UpdateMClassRequest;
use App\Models\ClassTeacherAssignment;
use App\Models\MClass;
use App\Models\SearchHistory;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherWorkHistory;
use App\Models\TeachingAssignment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class MClassController extends Controller
{
    protected $mClass;

    private const SORTABLE_COLUMNS = [
        'class_code' => 'c.class_code',
        'class_name' => 'c.class_name',
        'grade_level' => 'c.grade_level',
        'school_year' => 'c.school_year',
        'teacher_code' => 't.teacher_code',
        'full_name' => 't.full_name',
    ];

    // Số option teacher mỗi lần load của select2
    private const TEACHER_OPTIONS_PER_PAGE = 20;

    public function __construct()
    {
        $this->mClass = new MClass;
    }

    /**
     * List Classes
     */
    public function index(Request $request): View|RedirectResponse
    {
        // search conditions
        $searchHistory = new SearchHistory;
        $params = $searchHistory->getSearchConditions(request()->route()->getName());
        $classes = $this->paginateClasses($params, $request);

        // ?page vượt quá trang cuối -> về trang cuối
        if ($redirect = $this->redirectIfPageOutOfRange($classes)) {
            return $redirect;
        }

        return view('classes.index', [
            'search' => $params,
            'classes' => $classes,
        ]);
    }

    /**
     * search user (AJAX)
     */
    public function search(Request $request): JsonResponse
    {
        $params = $request->post();

        try {
            $searchHistory = new SearchHistory;
            $searchHistory->saveSearchConditions('classes', $params);
            $classes = $this->paginateClasses($params, $request);

            return response()->json([
                'success' => true,
                'total' => $classes->total(),
                'message' => $classes->total() === 0 ? 'No classes found.' : null,
                'url' => $classes->url(1),
                'html' => view('classes.partials.class-list', ['classes' => $classes])->render(),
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
     * Lấy danh sách classes có phân trang.
     *
     * @param  array<string, mixed>  $params
     */
    private function paginateClasses(array $params, Request $request): LengthAwarePaginator
    {
        $perPage = $this->resolvePerPage($request);
        $sort = $this->resolveSort($request, self::SORTABLE_COLUMNS);

        return $this->mClass->paginateListClasses($params, $perPage, $sort['column'], $sort['direction'])
            ->withPath(route('classes'))
            ->appends($this->paginationQuery($params, $perPage) + $this->sortQuery($sort));
    }

    /**
     * Create Class View
     */
    public function create(Request $request): View
    {
        // Danh sách teacher lần đầu: trang 1, per_page mặc định
        // (per_page trên URL là của danh sách classes, dùng để quay về sau khi lưu)
        $teachers = $this->paginateHomeroomTeachers([], (int) config('pagination.default_per_page', 10));

        return view('classes.create', [
            'listQuery' => $this->listQuery($request),
            'teachers' => $teachers,
        ]);
    }

    /**
     * Lưu class mới. Không chọn giáo viên chủ nhiệm -> homeroom_teacher_id = NULL.
     * Thành công về danh sách trang 1, giữ per_page + sort; điều kiện search lấy lại từ search_histories.
     */
    public function store(CreateMClassRequest $request): RedirectResponse
    {
        $params = $request->validated();
        $listQuery = $this->listQuery($request);

        DB::beginTransaction();

        try {
            $class = $this->mClass->insert($params);

            if ($class === false) {
                throw new InvalidArgumentException('Unable to create class.');
            }

            // Có giáo viên chủ nhiệm -> ghi phân công và lịch sử công tác
            if (! empty($class->homeroom_teacher_id)) {
                $this->assignHomeroomTeacher($class);
            }

            DB::commit();

            Log::info('Class created.', [
                'class_id' => $class->id,
                'homeroom_teacher_id' => $class->homeroom_teacher_id,
                'created_by' => $request->user()->id,
            ]);

            return redirect()->route('classes', $listQuery)->with('status', 'Class created successfully.');

        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('classes/create', $listQuery)->withInput()->with('error', $e->getMessage());

        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('classes/create', $listQuery)->withInput()->with('error', __('custom.error_processing'));
        }
    }

    /**
     * Text position của teacher_work_histories cho giáo viên chủ nhiệm của class.
     */
    private function homeroomPosition(MClass $class): string
    {
        return __('custom.homeroom_teacher_position', [
            'class_code' => $class->class_code,
            'school_year' => $class->school_year,
        ]);
    }

    /**
     * Đổi giáo viên chủ nhiệm: kết thúc phân công và lịch sử công tác của giáo viên cũ (end_date = hôm nay),
     * rồi nếu có giáo viên mới thì ghi phân công mới như khi tạo class.
     * $oldPosition là position tính theo class_code/school_year trước khi update.
     */
    private function changeHomeroomTeacher(MClass $class, ?int $oldTeacherId, ?string $oldPosition): void
    {
        if (! empty($oldTeacherId)) {
            $today = now()->toDateString();

            (new ClassTeacherAssignment)->endByClassAndTeacher($class->id, $oldTeacherId, $today);
            (new TeacherWorkHistory)->endByTeacher($oldTeacherId, (string) $oldPosition, $today);
        }

        if (! empty($class->homeroom_teacher_id)) {
            $this->assignHomeroomTeacher($class);
        }
    }

    /**
     * Ghi nhận giáo viên chủ nhiệm của class vừa tạo: insert class_teacher_assignments và teacher_work_histories.
     */
    private function assignHomeroomTeacher(MClass $class): void
    {
        $teacher = (new Teacher)->getWorkingTeacherById((int) $class->homeroom_teacher_id);

        if (! $teacher) {
            throw new InvalidArgumentException(__('custom.homeroom_teacher_invalid'));
        }

        $today = now()->toDateString();

        (new ClassTeacherAssignment)->insert([
            'class_id' => $class->id,
            'teacher_id' => $teacher->id,
            'class_code' => $class->class_code,
            'teacher_code' => $teacher->teacher_code,
            'teacher_name' => $teacher->full_name,
            'start_date' => $today,
        ]);

        (new TeacherWorkHistory)->insert([
            'teacher_id' => $teacher->id,
            'teacher_code' => $teacher->teacher_code,
            'position' => $this->homeroomPosition($class),
            'description' => null,
            'start_date' => $today,
        ]);
    }

    /**
     * Edit Class View
     */
    public function edit(Request $request): View|RedirectResponse
    {
        $request->validate([
            'id' => 'required|integer',
        ]);

        $listQuery = $this->listQuery($request);
        $class = $this->mClass->getClassDetail((int) $request->input('id'));

        if (empty($class)) {
            return redirect()->route('classes', $listQuery)->with('error', 'Class not found.');
        }

        return view('classes.edit', $class + [
            'listQuery' => $listQuery,
            'students' => (new Student)->getStudentsByClass((int) $class['id']),
            'assignments' => (new TeachingAssignment)->getAssignmentsByClass((int) $class['id']),
            'currentSemesterId' => (new Semester)->getCurrentSemesterOption()['id'] ?? null,
            'historyAssignments' => (new TeachingAssignment)->getHistoryAssignmentsByClass((int) $class['id']),
        ]);
    }

    /**
     * Cập nhật class. Không có giáo viên chủ nhiệm -> homeroom_teacher_id = NULL.
     * Thành công về danh sách trang 1, giữ per_page + sort; điều kiện search lấy lại từ search_histories.
     */
    public function update(UpdateMClassRequest $request): RedirectResponse
    {
        $id = (int) $request->input('id');
        $params = $request->validated();
        $listQuery = $this->listQuery($request);

        DB::beginTransaction();

        try {
            // Lưu lại giáo viên chủ nhiệm và thông tin class trước khi update để so sánh
            $oldClass = MClass::find($id);
            $oldHomeroomTeacherId = $oldClass?->homeroom_teacher_id;
            $oldPosition = $oldClass ? $this->homeroomPosition($oldClass) : null;

            $class = $this->mClass->updateClass($id, $params);

            if ($class === false) {
                throw new InvalidArgumentException('Unable to update class.');
            }

            // homeroom_teacher_id thay đổi -> kết thúc phân công cũ, ghi phân công mới (nếu có)
            if ((int) $oldHomeroomTeacherId !== (int) $class->homeroom_teacher_id) {
                $this->changeHomeroomTeacher($class, $oldHomeroomTeacherId, $oldPosition);
            }

            DB::commit();

            Log::info('Class updated.', [
                'class_id' => $class->id,
                'homeroom_teacher_id' => $class->homeroom_teacher_id,
                'updated_by' => $request->user()->id,
            ]);

            return redirect()->route('classes', $listQuery)->with('status', 'Class updated successfully.');

        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('classes/edit', ['id' => $id] + $listQuery)->withInput()->with('error', $e->getMessage());

        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('classes/edit', ['id' => $id] + $listQuery)->withInput()->with('error', __('custom.error_processing'));
        }
    }

    /**
     * Xóa class (xóa logic: del_flg = 1), gọi bằng AJAX.
     * Không được phép xóa (năm học còn hiệu lực, không tìm thấy) vẫn trả 200 + message để hiện popup.
     * Thành công trả về URL danh sách trang 1, giữ per_page + sort.
     */
    public function delete(Request $request): JsonResponse
    {
        $request->validate([
            'id' => 'required|integer',
        ]);

        try {
            $class = MClass::find((int) $request->input('id'));

            // Chỉ xóa được class của năm học đã kết thúc
            if ($class !== null && ! $class->del_flg && $this->mClass->isSchoolYearActive($class->school_year)) {
                return response()->json([
                    'success' => false,
                    'message' => __('custom.class_school_year_active'),
                ]);
            }

            $class = $this->mClass->deleteClass((int) $request->input('id'), (int) $request->user()->id);

            if ($class === false) {
                return response()->json([
                    'success' => false,
                    'message' => 'Class not found or already deleted.',
                ]);
            }

            Log::info('Class deleted (del_flg = 1).', [
                'class_id' => $class->id,
                'deleted_by' => $request->user()->id,
            ]);

            $request->session()->flash('status', 'Class deleted successfully.');

            return response()->json([
                'success' => true,
                'redirect' => route('classes', $this->listQuery($request)),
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
     * Option teacher cho select2 (AJAX): search theo full_name hoặc teacher_code.
     */
    public function teacherOptions(Request $request): JsonResponse
    {
        $request->validate([
            'keyword' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $teacher = new Teacher();
            $teachers = $teacher->paginateTeacherOptions($request->input('keyword'), self::TEACHER_OPTIONS_PER_PAGE);

            return response()->json([
                'success' => true,
                'results' => collect($teachers->items())->map(fn (array $item) => [
                    'id' => $item['id'],
                    'text' => $item['full_name'],
                ])->values(),
                'more' => $teachers->hasMorePages(),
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
     * Danh sách teacher để chọn giáo viên chủ nhiệm (AJAX, trả HTML partial).
     */
    public function teacherList(Request $request): JsonResponse
    {
        // $request->validate([
        //     'keyword' => ['nullable', 'string', 'max:255'],
        //     'teacher_id' => ['nullable', 'integer'],
        //     'selected_teacher_id' => ['nullable', 'integer'],
        // ]);

        try {
            $params = $request->only('keyword', 'teacher_id');
            $teachers = $this->paginateHomeroomTeachers($params, $this->resolvePerPage($request));

            return response()->json([
                'success' => true,
                'total' => $teachers->total(),
                'html' => view('classes.partials.teacher-list', [
                    'teachers' => $teachers,
                    'selectedTeacherId' => $request->input('selected_teacher_id'),
                    'currentClassId' => $request->input('current_class_id'),
                ])->render(),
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
     * Lấy danh sách teacher (chọn giáo viên chủ nhiệm) có phân trang, không sort.
     *
     * @param  array<string, mixed>  $params
     */
    private function paginateHomeroomTeachers(array $params, int $perPage): LengthAwarePaginator
    {
        $teacher = new Teacher();
        $params = array_filter($params, fn ($value) => $value !== null && $value !== '');

        return $teacher->paginateHomeroomTeachers($params, $perPage)
            ->withPath(route('classes/teacher-list'))
            ->appends($params + $this->paginationQuery([], $perPage));
    }

    /**
     * per_page + sort của danh sách classes, giữ lại khi quay về /classes.
     *
     * @return array<string, mixed>
     */
    private function listQuery(Request $request): array
    {
        $sort = $this->resolveSort($request, self::SORTABLE_COLUMNS);

        return $this->paginationQuery([], $this->resolvePerPage($request)) + $this->sortQuery($sort);
    }
}
