<?php

namespace App\Http\Controllers\TeachingAssignments;

use App\Http\Controllers\Controller;
use App\Models\MClass;
use App\Models\SearchHistory;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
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

        // Chưa từng search (hoặc chưa chọn semester) -> mặc định semester đang diễn ra
        if (! array_key_exists('semester_id', $params) && $defaultSemester !== null) {
            $params['semester_id'] = (string) $defaultSemester['id'];
        }

        // Text đang chọn của các select2. Option không còn hợp lệ (đã xóa, inactive) -> bỏ lọc, khớp với select để trống
        $selected = [
            'teacher_id' => $this->optionOf($params, 'teacher_id', fn (int $id) => (new Teacher)->getTeacherOption($id)),
            'class_id' => $this->optionOf($params, 'class_id', fn (int $id) => (new MClass)->getClassOption($id)),
            'subject_id' => $this->optionOf($params, 'subject_id', fn (int $id) => (new Subject)->getSubjectOption($id)),
            'semester_id' => $this->optionOf($params, 'semester_id', fn (int $id) => (new Semester)->getSemesterOption($id)),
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
}
