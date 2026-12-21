<?php

namespace App\Http\Controllers\Subjects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subjects\CreateSubjectRequest;
use App\Http\Requests\Subjects\UpdateSubjectRequest;
use App\Models\SearchHistory;
use App\Models\Subject;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class SubjectController extends Controller
{
    protected $subject;

    private const SORTABLE_COLUMNS = [
        'code' => 's.code',
        'name' => 's.name',
        'description' => 's.description',
    ];

    public function __construct()
    {
        $this->subject = new Subject;
    }

    /**
     * List Subjects
     */
    public function index(Request $request): View|RedirectResponse
    {
        $searchHistory = new SearchHistory;
        $params = $searchHistory->getSearchConditions($request->route()->getName());
        $subjects = $this->paginateSubjects($params, $request);

        // ?page vượt quá trang cuối -> về trang cuối
        if ($redirect = $this->redirectIfPageOutOfRange($subjects)) {
            return $redirect;
        }

        return view('subjects.index', ['search' => $params, 'subjects' => $subjects]);
    }

    /**
     * Search subject (AJAX)
     */
    public function search(Request $request): JsonResponse
    {
        $params = $request->post();

        try {
            $searchHistory = new SearchHistory;
            $searchHistory->saveSearchConditions('subjects', $params);
            $subjects = $this->paginateSubjects($params, $request);

            return response()->json([
                'success' => true,
                'total' => $subjects->total(),
                'message' => $subjects->total() === 0 ? 'No subjects found.' : null,
                'url' => $subjects->url(1),
                'html' => view('subjects.partials.subject-list', ['subjects' => $subjects])->render(),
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
     * Create Subject View
     */
    public function create(Request $request): View
    {
        return view('subjects.create', ['listQuery' => $this->listQuery($request)]);
    }

    /**
     * Lưu subject mới.
     * Thành công về danh sách trang 1, giữ per_page + sort; điều kiện search lấy lại từ search_histories.
     */
    public function store(CreateSubjectRequest $request): RedirectResponse
    {
        $params = $request->validated();
        $listQuery = $this->listQuery($request);

        DB::beginTransaction();

        try {
            $subject = $this->subject->insert($params);

            DB::commit();

            Log::info('Subject created.', [
                'subject_id' => $subject->id,
                'subject_code' => $subject->code,
                'created_by' => $request->user()->id,
            ]);

            return redirect()->route('subjects', $listQuery)->with('status', 'Subject created successfully.');
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('subjects/create', $listQuery)->withInput()->with('error', __('custom.error_processing'));
        }
    }

    /**
     * Edit Subject View
     */
    public function edit(Request $request): View|RedirectResponse
    {
        $request->validate([
            'id' => 'required|integer',
        ]);

        $listQuery = $this->listQuery($request);
        $subject = $this->subject->getSubjectDetail((int) $request->input('id'));

        if (empty($subject)) {
            return redirect()->route('subjects', $listQuery)->with('error', 'Subject not found.');
        }

        return view('subjects.edit', $subject + ['listQuery' => $listQuery]);
    }

    /**
     * Cập nhật subject.
     * Thành công về danh sách trang 1, giữ per_page + sort; điều kiện search lấy lại từ search_histories.
     */
    public function update(UpdateSubjectRequest $request): RedirectResponse
    {
        $id = (int) $request->input('id');
        $params = $request->validated();
        $listQuery = $this->listQuery($request);

        DB::beginTransaction();

        try {
            $subject = $this->subject->updateSubject($id, $params);

            if ($subject === false) {
                throw new InvalidArgumentException('Unable to update subject.');
            }

            DB::commit();

            Log::info('Subject updated.', [
                'subject_id' => $subject->id,
                'subject_code' => $subject->code,
                'updated_by' => $request->user()->id,
            ]);

            return redirect()->route('subjects', $listQuery)->with('status', 'Subject updated successfully.');
        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('subjects/edit', ['id' => $id] + $listQuery)->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('subjects/edit', ['id' => $id] + $listQuery)->withInput()->with('error', __('custom.error_processing'));
        }
    }

    /**
     * Xóa subject (xóa logic: del_flg = 1).
     * Xong quay về danh sách trang 1, giữ per_page + sort; điều kiện search lấy lại từ search_histories.
     */
    public function delete(Request $request): RedirectResponse
    {
        $request->validate([
            'id' => 'required|integer',
        ]);

        $listQuery = $this->listQuery($request);

        try {
            $subject = $this->subject->deleteSubject((int) $request->input('id'), (int) $request->user()->id);

            if ($subject === false) {
                throw new InvalidArgumentException('Subject not found or already deleted.');
            }

            Log::info('Subject deleted (del_flg = 1).', [
                'subject_id' => $subject->id,
                'deleted_by' => $request->user()->id,
            ]);

            return redirect()->route('subjects', $listQuery)->with('status', 'Subject deleted successfully.');
        } catch (InvalidArgumentException $e) {
            report($e);

            return redirect()->route('subjects', $listQuery)->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('subjects', $listQuery)->with('error', __('custom.error_processing'));
        }
    }

    /**
     * Lấy danh sách subjects có phân trang.
     *
     * @param  array<string, mixed>  $params
     */
    private function paginateSubjects(array $params, Request $request): LengthAwarePaginator
    {
        $perPage = $this->resolvePerPage($request);
        $sort = $this->resolveSort($request, self::SORTABLE_COLUMNS);

        return $this->subject->paginateListSubjects($params, $perPage, $sort['column'], $sort['direction'])
            ->withPath(route('subjects'))
            ->appends($this->paginationQuery($params, $perPage) + $this->sortQuery($sort));
    }

    /**
     * per_page + sort của danh sách subjects, giữ lại khi quay về /subjects.
     *
     * @return array<string, mixed>
     */
    private function listQuery(Request $request): array
    {
        $sort = $this->resolveSort($request, self::SORTABLE_COLUMNS);

        return $this->paginationQuery([], $this->resolvePerPage($request)) + $this->sortQuery($sort);
    }
}
