<?php

namespace App\Http\Controllers\Students;

use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Students\CreateStudentRequest;
use App\Http\Requests\Students\CreateStudentStatusRequest;
use App\Http\Requests\Students\UpdateStudentRequest;
use App\Models\MClass;
use App\Models\SearchHistory;
use App\Models\Student;
use App\Models\StudentClassHistories;
use App\Models\StudentStatusHistories;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class StudentController extends Controller
{
    protected $student;

    private const SORTABLE_COLUMNS = [
        'student_code' => 's.student_code',
        'full_name' => 's.full_name',
        'address' => 's.address',
        'class_name' => 'c.class_name',
        'class_code' => 'c.class_code',
        'school_year' => 'c.school_year',
    ];

    // Số option class mỗi lần load của select2
    private const CLASS_OPTIONS_PER_PAGE = 20;

    public function __construct()
    {
        $this->student = new Student;
    }

    /**
     * List Students
     */
    public function index(Request $request): View|RedirectResponse
    {
        $searchHistory = new SearchHistory;
        $params = $searchHistory->getSearchConditions($request->route()->getName());
        $selectedClass = (new MClass)->getClassOption((int) ($params['class_id'] ?? 0));

        // Class đã lưu trong điều kiện search bị xóa -> bỏ lọc, khớp với select đang để trống
        if ($selectedClass === null) {
            unset($params['class_id']);
        }

        $students = $this->paginateStudents($params, $request);

        // ?page vượt quá trang cuối -> về trang cuối
        if ($redirect = $this->redirectIfPageOutOfRange($students)) {
            return $redirect;
        }

        return view('students.index', [
            'search' => $params,
            'students' => $students,
            // Text của class đang chọn để hiển thị lại trên select2
            'selectedClass' => $selectedClass,
        ]);
    }

    /**
     * Search student (AJAX)
     */
    public function search(Request $request): JsonResponse
    {
        $params = $request->post();

        try {
            $searchHistory = new SearchHistory;
            $searchHistory->saveSearchConditions('students', $params);
            $students = $this->paginateStudents($params, $request);

            return response()->json([
                'success' => true,
                'total' => $students->total(),
                'message' => $students->total() === 0 ? 'No students found.' : null,
                'url' => $students->url(1),
                'html' => view('students.partials.student-list', ['students' => $students])->render(),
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
     * Create Student View
     */
    public function create(Request $request): View
    {
        return view('students.create', [
            'listQuery' => $this->listQuery($request),
            // Text của class đã chọn khi quay lại form do lỗi
            'selectedClass' => (new MClass)->getClassOption((int) old('class_id')),
        ]);
    }

    /**
     * Lưu student mới.
     * Thành công về danh sách trang 1, giữ per_page + sort; điều kiện search lấy lại từ search_histories.
     */
    public function store(CreateStudentRequest $request): RedirectResponse
    {
        $params = $request->validated();
        $listQuery = $this->listQuery($request);

        DB::beginTransaction();

        try {
            $student = $this->student->insert($params);

            if ($student === false) {
                throw new InvalidArgumentException('Unable to create student.');
            }

            DB::commit();

            Log::info('Student created.', [
                'student_id' => $student->id,
                'student_code' => $student->student_code,
                'created_by' => $request->user()->id,
            ]);

            return redirect()->route('students', $listQuery)->with('status', 'Student created successfully.');
        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('students/create', $listQuery)->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('students/create', $listQuery)->withInput()->with('error', __('custom.error_processing'));
        }
    }

    /**
     * Edit Student View
     */
    public function edit(Request $request): View|RedirectResponse
    {
        $request->validate([
            'id' => 'required|integer',
        ]);

        $listQuery = $this->listQuery($request);
        $student = $this->student->getStudentDetail((int) $request->input('id'));

        if (empty($student)) {
            return redirect()->route('students', $listQuery)->with('error', 'Student not found.');
        }

        $mClass = new MClass;
        // Class hiện tại lấy cả class đã xóa để hiển thị tên trong popup đổi class
        $currentClass = $mClass->getClassOption((int) $student['class_id'], true);

        return view('students.edit', $student + [
            'listQuery' => $listQuery,
            // Student inactive chỉ xem thông tin, không sửa và không thêm trạng thái
            'isInactive' => (int) $student['status'] === StudentStatus::Inactive->value,
            'student' => $student,
            'classHistories' => (new StudentClassHistories)->getHistoriesByStudent((int) $student['id']),
            'statusHistories' => (new StudentStatusHistories)->getHistoriesByStudent((int) $student['id']),
            'currentClass' => $currentClass,
            // Select chỉ nhận class chưa xóa
            'selectedClass' => $mClass->getClassOption((int) old('class_id', $student['class_id'])),
        ]);
    }

    /**
     * Cập nhật student.
     * Thành công về danh sách trang 1, giữ per_page + sort; điều kiện search lấy lại từ search_histories.
     */
    public function update(UpdateStudentRequest $request): RedirectResponse
    {
        $id = (int) $request->input('id');
        $params = $request->validated();
        $listQuery = $this->listQuery($request);

        DB::beginTransaction();

        try {
            $student = $this->student->updateStudent($id, $params);

            if ($student === false) {
                throw new InvalidArgumentException('Unable to update student.');
            }

            DB::commit();

            Log::info('Student updated.', [
                'student_id' => $student->id,
                'student_code' => $student->student_code,
                'updated_by' => $request->user()->id,
            ]);

            return redirect()->route('students', $listQuery)->with('status', 'Student updated successfully.');
        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('students/edit', ['id' => $id] + $listQuery)->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('students/edit', ['id' => $id] + $listQuery)->withInput()->with('error', __('custom.error_processing'));
        }
    }

    /**
     * Thêm trạng thái cho student (popup Add Student Status ở students/edit). Xong quay lại màn hình edit.
     */
    public function addStatus(CreateStudentStatusRequest $request): RedirectResponse
    {
        $params = $request->validated();
        $redirect = redirect()->route('students/edit', ['id' => $params['student_id']] + $this->listQuery($request));

        DB::beginTransaction();

        try {
            if (! $this->student->lockActiveStudent((int) $params['student_id'])) {
                throw new InvalidArgumentException('Unable to add status to an inactive student.');
            }

            $history = (new StudentStatusHistories)->addStatus($params, (int) $request->user()->id);

            if (in_array($history->type, StudentStatusHistories::LEAVING_TYPES, true)) {
                $this->student->inactivateStudent((int) $params['student_id']);
                (new StudentClassHistories)->closeCurrentHistory((int) $params['student_id']);
            }

            DB::commit();

            Log::info('Student status added.', [
                'student_id' => $history->student_id,
                'type' => $history->type,
                'created_by' => $request->user()->id,
            ]);

            return $redirect->with('status', 'Student status added successfully.');
        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return $redirect->with('error', $e->getMessage());
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return $redirect->withInput()->with('error', __('custom.error_processing'));
        }
    }

    /**
     * Option class cho select2 (AJAX): search theo class_name hoặc class_code.
     */
    public function classOptions(Request $request): JsonResponse
    {
        $request->validate([
            'keyword' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $classes = (new MClass)->paginateClassOptions($request->input('keyword'), self::CLASS_OPTIONS_PER_PAGE);

            return response()->json([
                'success' => true,
                'results' => $classes->items(),
                'more' => $classes->hasMorePages(),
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
     * Lấy danh sách students có phân trang.
     *
     * @param  array<string, mixed>  $params
     */
    private function paginateStudents(array $params, Request $request): LengthAwarePaginator
    {
        $perPage = $this->resolvePerPage($request);
        $sort = $this->resolveSort($request, self::SORTABLE_COLUMNS);

        return $this->student->paginateListStudents($params, $perPage, $sort['column'], $sort['direction'])
            ->withPath(route('students'))
            ->appends($this->paginationQuery($params, $perPage) + $this->sortQuery($sort));
    }

    /**
     * per_page + sort của danh sách students, giữ lại khi quay về /students.
     *
     * @return array<string, mixed>
     */
    private function listQuery(Request $request): array
    {
        $sort = $this->resolveSort($request, self::SORTABLE_COLUMNS);

        return $this->paginationQuery([], $this->resolvePerPage($request)) + $this->sortQuery($sort);
    }
}
