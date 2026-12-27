<?php

namespace App\Http\Controllers\TeachingAssignments;

use App\Enums\MClassGradeLevel;
use App\Enums\SemesterStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\TeachingAssignments\CreateStudentScoreDetailRequest;
use App\Http\Requests\TeachingAssignments\CreateTeachingAssignmentRequest;
use App\Http\Requests\TeachingAssignments\UpdateTeachingAssignmentByClassRequest;
use App\Models\MClass;
use App\Models\SearchHistory;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentScoreDetails;
use App\Models\StudentScores;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class TeachingAssignmentController extends Controller
{
    protected $teachingAssignment;

    private const SORTABLE_COLUMNS = [
        'school_year' => 's.school_year',
        'class_code' => 'c.class_code',
        'subject_name' => 'sub.name',
        'subject_code' => 'sub.code',
        'teacher_code' => 't.teacher_code',
        'user_name' => 'u.name',
    ];

    // Cột sort của màn hình dành cho role user
    private const USER_SORTABLE_COLUMNS = [
        'school_year' => 's.school_year',
        'class_code' => 'c.class_code',
        'subject_name' => 'sub.name',
        'subject_code' => 'sub.code',
    ];

    // Số option mỗi lần load của select2
    private const OPTIONS_PER_PAGE = 20;

    public function __construct()
    {
        $this->teachingAssignment = new TeachingAssignment;
    }

    /**
     * List Teaching Assignments
     */
    public function index(Request $request): View|RedirectResponse
    {
        $searchHistory = new SearchHistory;
        $params = $searchHistory->getSearchConditions($request->route()->getName());
        $defaultSemester = (new Semester)->getCurrentSemesterOption();

        if (! array_key_exists('active_semester_id', $params) && $defaultSemester !== null) {
            $params['active_semester_id'] = (string) $defaultSemester['id'];
        }

        // Text đang chọn của các select2. Option không còn hợp lệ (đã xóa, inactive) -> bỏ lọc, khớp với select để trống
        $selected = [
            'teacher_id' => $this->optionOf($params, 'teacher_id', fn (int $id) => (new Teacher)->getTeacherOption($id)),
            'class_id' => $this->optionOf($params, 'class_id', fn (int $id) => (new MClass)->getClassOption($id)),
            'subject_id' => $this->optionOf($params, 'subject_id', fn (int $id) => (new Subject)->getSubjectOption($id)),
            'active_semester_id' => $this->optionOf($params, 'active_semester_id', fn (int $id) => (new Semester)->getSemesterOption($id)),
            'inactive_semester_id' => $this->optionOf($params, 'inactive_semester_id', fn (int $id) => (new Semester)->getSemesterOption($id, SemesterStatus::Inactive)),
        ];

        foreach ($selected as $field => $option) {
            if ($option === null) {
                unset($params[$field]);
            }
        }

        $teachingAssignments = $this->paginateTeachingAssignments($params, $request);

        // ?page vượt quá trang cuối -> về trang cuối
        if ($redirect = $this->redirectIfPageOutOfRange($teachingAssignments)) {
            return $redirect;
        }

        return view('teaching-assignments.index', [
            'search' => $params,
            'teachingAssignments' => $teachingAssignments,
            'selected' => $selected,
            // Dùng cho nút Reset Search: về lại điều kiện mặc định
            'defaultSemester' => $defaultSemester,
        ]);
    }

    /**
     * Search teaching assignment (AJAX)
     */
    public function search(Request $request): JsonResponse
    {
        $params = $request->post();

        try {
            $searchHistory = new SearchHistory;
            $searchHistory->saveSearchConditions('teaching-assignments', $params);
            $teachingAssignments = $this->paginateTeachingAssignments($params, $request);

            return response()->json([
                'success' => true,
                'total' => $teachingAssignments->total(),
                'message' => $teachingAssignments->total() === 0 ? 'No teaching assignments found.' : null,
                'url' => $teachingAssignments->url(1),
                'html' => view('teaching-assignments.partials.teaching-assignment-list', [
                    'teachingAssignments' => $teachingAssignments,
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
     * List Teaching Assignments của user đang đăng nhập (role user)
     */
    public function indexUser(Request $request): View|RedirectResponse
    {
        $searchHistory = new SearchHistory;
        $params = $searchHistory->getSearchConditions($request->route()->getName());
        $defaultSemester = (new Semester)->getCurrentSemesterOption();

        if (! array_key_exists('active_semester_id', $params) && $defaultSemester !== null) {
            $params['active_semester_id'] = (string) $defaultSemester['id'];
        }

        // Option không còn hợp lệ (đã xóa, sai status) -> bỏ lọc, khớp với select để trống
        $selected = [
            'class_id' => $this->optionOf($params, 'class_id', fn (int $id) => (new MClass)->getClassOption($id)),
            'subject_id' => $this->optionOf($params, 'subject_id', fn (int $id) => (new Subject)->getSubjectOption($id)),
            'active_semester_id' => $this->optionOf($params, 'active_semester_id', fn (int $id) => (new Semester)->getSemesterOption($id)),
            'inactive_semester_id' => $this->optionOf($params, 'inactive_semester_id', fn (int $id) => (new Semester)->getSemesterOption($id, SemesterStatus::Inactive)),
        ];

        foreach ($selected as $field => $option) {
            if ($option === null) {
                unset($params[$field]);
            }
        }

        $teachingAssignments = $this->paginateUserTeachingAssignments($params, $request);

        if ($redirect = $this->redirectIfPageOutOfRange($teachingAssignments)) {
            return $redirect;
        }

        return view('teaching-assignments.user-index', [
            'search' => $params,
            'teachingAssignments' => $teachingAssignments,
            'selected' => $selected,
            'defaultSemester' => $defaultSemester,
        ]);
    }

    /**
     * Search teaching assignment của user đang đăng nhập (AJAX)
     */
    public function searchUser(Request $request): JsonResponse
    {
        $params = $request->post();

        try {
            $searchHistory = new SearchHistory;
            $searchHistory->saveSearchConditions('teaching-assignments-user', $params);
            $teachingAssignments = $this->paginateUserTeachingAssignments($params, $request);

            return response()->json([
                'success' => true,
                'total' => $teachingAssignments->total(),
                'message' => $teachingAssignments->total() === 0 ? 'No teaching assignments found.' : null,
                'url' => $teachingAssignments->url(1),
                'html' => view('teaching-assignments.partials.teaching-assignment-user-list', [
                    'teachingAssignments' => $teachingAssignments,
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
     * Màn hình nhập điểm của 1 teaching assignment (role user): thông tin class + danh sách students.
     * Nhận id (teaching_assignments.id) bằng POST, chỉ xem được assignment của chính user.
     */
    public function classDetailsUser(Request $request): View|RedirectResponse
    {
        $request->validate([
            'id' => 'required|integer',
        ]);

        $assignment = $this->teachingAssignment->getAssignmentByUser((int) $request->input('id'), (int) $request->user()->id);
        $class = $assignment === [] ? [] : (new MClass)->getClassInfoWithHomeroomTeacher((int) $assignment['class_id']);

        if ($class === []) {
            return redirect()->route('teaching-assignments-user')->with('error', 'Teaching assignment not found.');
        }

        return view('teaching-assignments.user-class-details', [
            'class' => $class,
            // Chỉ cho nhập điểm khi semesters.status = 0 và m_classes.status = 0
            'canEnterScores' => (int) ($assignment['semester_status'] ?? 1) === 0 && (int) $class['class_status'] === 0,
            'teachingAssignmentId' => (int) $assignment['id'],
            'students' => (new Student)->getStudentsByClassOrderByCode((int) $class['id'], (int) $assignment['id']),
        ]);
    }

    /**
     * Điểm chi tiết của 1 student_scores (AJAX, popup Detail). Không có dữ liệu thì báo lỗi.
     * Chỉ xem được assignment của chính user.
     */
    public function scoreDetailsUser(Request $request): JsonResponse
    {
        $request->validate([
            'teaching_assignment_id' => 'required|integer',
            'student_score_id' => 'required|integer',
        ]);

        try {
            $teachingAssignmentId = (int) $request->input('teaching_assignment_id');

            $assignment = $this->teachingAssignment->getAssignmentByUser($teachingAssignmentId, (int) $request->user()->id);
            $details = $assignment === []
                ? []
                : (new StudentScoreDetails)->getDetailsByStudentScore((int) $request->input('student_score_id'), $teachingAssignmentId);

            if ($details === []) {
                return response()->json(['success' => false, 'message' => 'No scores found.'], 404);
            }

            // Nút Delete chỉ hiện khi còn được nhập điểm (semesters.status = 0 và m_classes.status = 0)
            $class = (new MClass)->getClassInfoWithHomeroomTeacher((int) $assignment['class_id']);
            $canDelete = (int) ($assignment['semester_status'] ?? 1) === 0 && (int) ($class['class_status'] ?? 1) === 0;

            return response()->json([
                'success' => true,
                'html' => view('teaching-assignments.partials.student-score-detail-list', [
                    'details' => $details,
                    'canDelete' => $canDelete,
                ])->render(),
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['success' => false, 'message' => __('custom.error_processing')], 500);
        }
    }

    /**
     * Thêm điểm chi tiết cho 1 student (AJAX, popup Enter Scores).
     * Chưa có student_scores của student trong teaching assignment thì tạo mới, sau đó thêm student_score_details.
     */
    public function storeScoreDetailUser(CreateStudentScoreDetailRequest $request): JsonResponse
    {
        $params = $request->validated();

        DB::beginTransaction();

        try {
            $assignment = $this->teachingAssignment->getAssignmentByUser((int) $params['teaching_assignment_id'], (int) $request->user()->id);
            $class = $assignment === [] ? [] : (new MClass)->getClassInfoWithHomeroomTeacher((int) $assignment['class_id']);

            // Chỉ nhập điểm cho assignment của chính user, khi semesters.status = 0 và m_classes.status = 0
            if ($class === [] || (int) $assignment['semester_status'] !== 0 || (int) $class['class_status'] !== 0) {
                throw new InvalidArgumentException('Unable to enter scores for this teaching assignment.');
            }

            if (! (new Student)->existsInClass((int) $params['student_id'], (int) $class['id'])) {
                throw new InvalidArgumentException('Student not found in this class.');
            }

            $studentScore = (new StudentScores)->findOrInsert(
                (int) $params['teaching_assignment_id'],
                (int) $params['student_id'],
                isset($params['student_score_id']) ? (int) $params['student_score_id'] : null,
            );

            $detail = (new StudentScoreDetails)->insert([
                'student_score_id' => $studentScore->id,
                'score_type' => $params['score_type'],
                'score' => $params['score'],
                'description' => $params['description'] ?? null,
            ]);

            (new StudentScores)->updateTotalScore((int) $studentScore->id);

            DB::commit();

            Log::info('Student score detail created.', [
                'student_score_detail_id' => $detail->id,
                'student_score_id' => $studentScore->id,
                'created_by' => $request->user()->id,
            ]);

            session()->flash('status', 'Score saved successfully.');

            return response()->json([
                'success' => true,
                'url' => route('teaching-assignments-user/classes/details', ['id' => $params['teaching_assignment_id']]),
            ]);
        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json(['success' => false, 'message' => __('custom.error_processing')], 500);
        }
    }

    /**
     * Create Teaching Assignment View
     */
    public function create(Request $request): View
    {
        $semester = (new Semester)->getCurrentSemesterOption();

        return view('teaching-assignments.create', [
            'listQuery' => $this->listQuery($request),
            // Semester đang diễn ra, không cho sửa. Null nếu hiện không có semester nào
            'currentSemester' => $semester,
            // Text của các select2 khi quay lại form do lỗi
            'selectedClass' => (new MClass)->getClassOption((int) old('class_id')),
            'selectedTeacher' => (new Teacher)->getTeacherOption((int) old('teacher_id')),
            'selectedSubject' => (new Subject)->getSubjectOption((int) old('subject_id')),
        ]);
    }

    /**
     * Lưu teaching assignment mới.
     * Thành công về danh sách trang 1, giữ per_page + sort; điều kiện search lấy lại từ search_histories.
     */
    public function store(CreateTeachingAssignmentRequest $request): RedirectResponse
    {
        $params = $request->validated();
        $listQuery = $this->listQuery($request);

        DB::beginTransaction();

        try {
            $teachingAssignment = $this->teachingAssignment->insert($params);

            DB::commit();

            Log::info('Teaching assignment created.', [
                'teaching_assignment_id' => $teachingAssignment->id,
                'created_by' => $request->user()->id,
            ]);

            return redirect()->route('teaching-assignments', $listQuery)->with('status', 'Teaching assignment created successfully.');
        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('teaching-assignments/create', $listQuery)->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('teaching-assignments/create', $listQuery)->withInput()->with('error', __('custom.error_processing'));
        }
    }

    /**
     * Màn hình phân công giảng dạy theo class + học kỳ (mở từ nút Change Assignments của classes/edit).
     * Nhận class_id, semester_id (POST hoặc GET).
     */
    public function editByClass(Request $request): View|RedirectResponse
    {
        $request->validate([
            'class_id' => 'required|integer',
            'semester_id' => 'required|integer',
        ]);

        $class = (new MClass)->getClassDetail((int) $request->input('class_id'));

        if (empty($class) || $class['del_flg']) {
            return redirect()->route('classes')->with('error', 'Class not found.');
        }

        $semester = (new Semester)->getSemesterOption((int) $request->input('semester_id'));

        if ($semester === null) {
            return redirect()->route('classes/edit', ['id' => $class['id']])->with('error', 'Semester not found.');
        }

        return view('teaching-assignments.edit', [
            'class' => $class,
            'semester' => $semester,
            'assignments' => $this->teachingAssignment->getAssignmentsByClassAndSemester((int) $class['id'], (int) $semester['id']),
        ]);
    }

    /**
     * Thêm teaching assignment cho 1 class trong 1 học kỳ (AJAX). Môn học đã có trong class thì báo lỗi.
     * Thành công trả lại danh sách assignments của class để cập nhật màn hình.
     */
    public function storeByClass(CreateTeachingAssignmentRequest $request): JsonResponse
    {
        $params = $request->validated();

        DB::beginTransaction();

        try {
            if ($this->teachingAssignment->existsSubjectInClass((int) $params['class_id'], (int) $params['semester_id'], (int) $params['subject_id'])) {
                throw new InvalidArgumentException('This subject has already been assigned to this class.');
            }

            if (! (new Teacher)->canTeachSubject((int) $params['teacher_id'], (int) $params['subject_id'])) {
                throw new InvalidArgumentException('The selected teacher is not available for this subject.');
            }

            $teachingAssignment = $this->teachingAssignment->insert($params);

            DB::commit();

            Log::info('Teaching assignment created by class.', [
                'teaching_assignment_id' => $teachingAssignment->id,
                'created_by' => $request->user()->id,
            ]);

            return $this->classAssignmentsResponse((int) $params['class_id'], (int) $params['semester_id']);
        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json(['success' => false, 'message' => __('custom.error_processing')], 500);
        }
    }

    /**
     * Đổi giáo viên của 1 teaching assignment thuộc class + học kỳ (AJAX). Không đổi môn học.
     */
    public function updateByClass(UpdateTeachingAssignmentByClassRequest $request): JsonResponse
    {
        $params = $request->validated();

        DB::beginTransaction();

        try {
            $teachingAssignment = $this->teachingAssignment->updateTeacherByClass(
                (int) $params['id'],
                (int) $params['class_id'],
                (int) $params['semester_id'],
                (int) $params['teacher_id'],
            );

            if ($teachingAssignment === false) {
                throw new InvalidArgumentException('Unable to update teaching assignment.');
            }

            DB::commit();

            Log::info('Teaching assignment updated by class.', [
                'teaching_assignment_id' => $teachingAssignment->id,
                'teacher_id' => $teachingAssignment->teacher_id,
                'updated_by' => $request->user()->id,
            ]);

            return $this->classAssignmentsResponse((int) $params['class_id'], (int) $params['semester_id']);
        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json(['success' => false, 'message' => __('custom.error_processing')], 500);
        }
    }

    /**
     * Option teacher cho select2 theo subject (AJAX): teacher có user active và có dạy subject_id.
     * Chưa chọn subject thì không có option.
     */
    public function teacherOptionsBySubject(Request $request): JsonResponse
    {
        $request->validate([
            'subject_id' => ['nullable', 'integer'],
        ]);

        if (! $request->filled('subject_id')) {
            return response()->json(['success' => true, 'results' => [], 'more' => false]);
        }

        return $this->optionsResponse($request, fn (?string $keyword) => (new Teacher)->paginateTeacherOptionsBySubject($keyword, self::OPTIONS_PER_PAGE, (int) $request->input('subject_id')));
    }

    /**
     * Option teacher cho select2 (AJAX): teacher có user active, search theo full_name hoặc teacher_code.
     */
    public function teacherOptions(Request $request): JsonResponse
    {
        return $this->optionsResponse($request, function (?string $keyword) {
            $teachers = (new Teacher)->paginateTeacherOptions($keyword, self::OPTIONS_PER_PAGE);

            return $teachers->through(fn (array $item) => ['id' => $item['id'], 'text' => $item['full_name']]);
        });
    }

    /**
     * Option class cho select2 (AJAX): class chưa xóa, search theo class_name hoặc class_code.
     */
    public function classOptions(Request $request): JsonResponse
    {
        return $this->optionsResponse($request, fn (?string $keyword) => (new MClass)->paginateClassOptions($keyword, self::OPTIONS_PER_PAGE, false));
    }

    /**
     * Option class cho select2 ở màn hình Add (AJAX): class chưa xóa thuộc khối grade_level,
     * không giới hạn school_year. Chưa chọn khối thì không có option.
     */
    public function createClassOptions(Request $request): JsonResponse
    {
        $request->validate([
            'grade_level' => ['nullable', Rule::enum(MClassGradeLevel::class)],
        ]);

        if (! $request->filled('grade_level')) {
            return response()->json(['success' => true, 'results' => [], 'more' => false]);
        }

        return $this->optionsResponse($request, fn (?string $keyword) => (new MClass)->paginateClassOptions($keyword, self::OPTIONS_PER_PAGE, false, (int) $request->input('grade_level')));
    }

    /**
     * Option subject cho select2 (AJAX): subject chưa xóa, search theo name hoặc code.
     */
    public function subjectOptions(Request $request): JsonResponse
    {
        return $this->optionsResponse($request, fn (?string $keyword) => (new Subject)->paginateSubjectOptions($keyword, self::OPTIONS_PER_PAGE));
    }

    /**
     * Option semester cho select2 (AJAX): semester Active.
     */
    public function semesterOptions(Request $request): JsonResponse
    {
        return $this->optionsResponse($request, fn (?string $keyword) => (new Semester)->paginateSemesterOptions($keyword, self::OPTIONS_PER_PAGE));
    }

    /**
     * Option semester inactive (status = 1) cho select2 ở màn hình search.
     */
    public function inactiveSemesterOptions(Request $request): JsonResponse
    {
        return $this->optionsResponse($request, fn (?string $keyword) => (new Semester)->paginateSemesterOptions($keyword, self::OPTIONS_PER_PAGE, SemesterStatus::Inactive));
    }

    /**
     * Response JSON danh sách assignments của class trong học kỳ (HTML partial + tổng số).
     */
    private function classAssignmentsResponse(int $classId, int $semesterId): JsonResponse
    {
        $assignments = $this->teachingAssignment->getAssignmentsByClassAndSemester($classId, $semesterId);

        return response()->json([
            'success' => true,
            'total' => count($assignments),
            'html' => view('teaching-assignments.partials.class-assignment-list', ['assignments' => $assignments])->render(),
        ]);
    }

    /**
     * Response JSON chung của các select2 option.
     *
     * @param  callable(?string): LengthAwarePaginator  $paginate
     */
    private function optionsResponse(Request $request, callable $paginate): JsonResponse
    {
        $request->validate([
            'keyword' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $options = $paginate($request->input('keyword'));

            return response()->json([
                'success' => true,
                'results' => array_values($options->items()),
                'more' => $options->hasMorePages(),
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
     * Option đang chọn của 1 select2, null nếu không chọn hoặc option không còn hợp lệ.
     *
     * @param  array<string, mixed>  $params
     * @param  callable(int): (array{id: int, text: string}|null)  $finder
     * @return array{id: int, text: string}|null
     */
    private function optionOf(array $params, string $field, callable $finder): ?array
    {
        $value = $params[$field] ?? '';

        return is_scalar($value) && (int) $value > 0 ? $finder((int) $value) : null;
    }

    /**
     * Lấy danh sách teaching assignments có phân trang.
     *
     * @param  array<string, mixed>  $params
     */
    private function paginateTeachingAssignments(array $params, Request $request): LengthAwarePaginator
    {
        $perPage = $this->resolvePerPage($request);
        $sort = $this->resolveSort($request, self::SORTABLE_COLUMNS);

        return $this->teachingAssignment->paginateListTeachingAssignments($params, $perPage, $sort['column'], $sort['direction'])
            ->withPath(route('teaching-assignments'))
            ->appends($this->paginationQuery($params, $perPage) + $this->sortQuery($sort));
    }

    /**
     * Lấy danh sách teaching assignments của user đang đăng nhập có phân trang.
     *
     * @param  array<string, mixed>  $params
     */
    private function paginateUserTeachingAssignments(array $params, Request $request): LengthAwarePaginator
    {
        $perPage = $this->resolvePerPage($request);
        $sort = $this->resolveSort($request, self::USER_SORTABLE_COLUMNS);

        return $this->teachingAssignment->paginateListTeachingAssignmentsByUser($params, $perPage, (int) $request->user()->id, $sort['column'], $sort['direction'])
            ->withPath(route('teaching-assignments-user'))
            ->appends($this->paginationQuery($params, $perPage) + $this->sortQuery($sort));
    }

    /**
     * per_page + sort của danh sách teaching assignments, giữ lại khi quay về danh sách.
     *
     * @return array<string, mixed>
     */
    private function listQuery(Request $request): array
    {
        $sort = $this->resolveSort($request, self::SORTABLE_COLUMNS);

        return $this->paginationQuery([], $this->resolvePerPage($request)) + $this->sortQuery($sort);
    }
}
