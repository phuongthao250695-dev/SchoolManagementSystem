<?php

namespace App\Http\Controllers\Semesters;

use App\Enums\SemesterStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Semesters\CreateSemesterRequest;
use App\Http\Requests\Semesters\UpdateSemesterRequest;
use App\Models\SearchHistory;
use App\Models\Semester;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class SemesterController extends Controller
{
    protected $semester;

    private const SORTABLE_COLUMNS = [
        'name' => 's.name',
        'school_year' => 's.school_year',
        'start_date' => 's.start_date',
        'end_date' => 's.end_date',
    ];

    public function __construct()
    {
        $this->semester = new Semester;
    }

    /**
     * List Semesters
     */
    public function index(Request $request): View|RedirectResponse
    {
        $searchHistory = new SearchHistory;
        $params = $searchHistory->getSearchConditions($request->route()->getName());

        if (! array_key_exists('status', $params)) {
            $params['status'] = (string) SemesterStatus::Active->value;
        }

        $semesters = $this->paginateSemesters($params, $request);

        // ?page vượt quá trang cuối -> về trang cuối
        if ($redirect = $this->redirectIfPageOutOfRange($semesters)) {
            return $redirect;
        }

        return view('semesters.index', ['search' => $params, 'semesters' => $semesters]);
    }

    /**
     * Search semester (AJAX)
     */
    public function search(Request $request): JsonResponse
    {
        $params = $request->post();

        try {
            $searchHistory = new SearchHistory;
            $searchHistory->saveSearchConditions('semesters', $params);
            $semesters = $this->paginateSemesters($params, $request);

            return response()->json([
                'success' => true,
                'total' => $semesters->total(),
                'message' => $semesters->total() === 0 ? 'No semesters found.' : null,
                'url' => $semesters->url(1),
                'html' => view('semesters.partials.semester-list', ['semesters' => $semesters])->render(),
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
     * Create Semester View
     */
    public function create(Request $request): View
    {
        return view('semesters.create', ['listQuery' => $this->listQuery($request)]);
    }

    /**
     * Lưu semester mới.
     * Thành công về danh sách trang 1, giữ per_page + sort; điều kiện search lấy lại từ search_histories.
     */
    public function store(CreateSemesterRequest $request): RedirectResponse
    {
        $params = $request->validated();
        $listQuery = $this->listQuery($request);

        DB::beginTransaction();

        try {
            $semester = $this->semester->insert($params);

            DB::commit();

            Log::info('Semester created.', [
                'semester_id' => $semester->id,
                'semester_name' => $semester->name,
                'created_by' => $request->user()->id,
            ]);

            return redirect()->route('semesters', $listQuery)->with('status', 'Semester created successfully.');
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('semesters/create', $listQuery)->withInput()->with('error', __('custom.error_processing'));
        }
    }

    /**
     * Edit Semester View
     */
    public function edit(Request $request): View|RedirectResponse
    {
        $request->validate([
            'id' => 'required|integer',
        ]);

        $listQuery = $this->listQuery($request);
        $semester = $this->semester->getSemesterDetail((int) $request->input('id'));

        if (empty($semester)) {
            return redirect()->route('semesters', $listQuery)->with('error', 'Semester not found.');
        }

        return view('semesters.edit', $semester + ['listQuery' => $listQuery]);
    }

    /**
     * Cập nhật semester.
     * Thành công về danh sách trang 1, giữ per_page + sort; điều kiện search lấy lại từ search_histories.
     */
    public function update(UpdateSemesterRequest $request): RedirectResponse
    {
        $id = (int) $request->input('id');
        $params = $request->validated();
        $listQuery = $this->listQuery($request);

        DB::beginTransaction();

        try {
            $semester = $this->semester->updateSemester($id, $params);

            if ($semester === false) {
                throw new InvalidArgumentException('Unable to update semester.');
            }

            DB::commit();

            Log::info('Semester updated.', [
                'semester_id' => $semester->id,
                'semester_name' => $semester->name,
                'updated_by' => $request->user()->id,
            ]);

            return redirect()->route('semesters', $listQuery)->with('status', 'Semester updated successfully.');
        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('semesters/edit', ['id' => $id] + $listQuery)->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('semesters/edit', ['id' => $id] + $listQuery)->withInput()->with('error', __('custom.error_processing'));
        }
    }

    /**
     * Chuyển semester sang Inactive (status = 1).
     * Xong quay về danh sách trang 1, giữ per_page + sort; điều kiện search lấy lại từ search_histories.
     */
    public function inactive(Request $request): RedirectResponse
    {
        $request->validate([
            'id' => 'required|integer',
        ]);

        $listQuery = $this->listQuery($request);

        try {
            $semester = $this->semester->inactiveSemester((int) $request->input('id'));

            if ($semester === false) {
                throw new InvalidArgumentException('Semester not found or already inactive.');
            }

            Log::info('Semester inactivated (status = 1).', [
                'semester_id' => $semester->id,
                'updated_by' => $request->user()->id,
            ]);

            return redirect()->route('semesters', $listQuery)->with('status', 'Semester inactivated successfully.');
        } catch (InvalidArgumentException $e) {
            report($e);

            return redirect()->route('semesters', $listQuery)->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('semesters', $listQuery)->with('error', __('custom.error_processing'));
        }
    }

    /**
     * Lấy danh sách semesters có phân trang.
     *
     * @param  array<string, mixed>  $params
     */
    private function paginateSemesters(array $params, Request $request): LengthAwarePaginator
    {
        $perPage = $this->resolvePerPage($request);
        $sort = $this->resolveSort($request, self::SORTABLE_COLUMNS);

        return $this->semester->paginateListSemesters($params, $perPage, $sort['column'], $sort['direction'])
            ->withPath(route('semesters'))
            ->appends($this->paginationQuery($params, $perPage) + $this->sortQuery($sort));
    }

    /**
     * per_page + sort của danh sách semesters, giữ lại khi quay về /semesters.
     *
     * @return array<string, mixed>
     */
    private function listQuery(Request $request): array
    {
        $sort = $this->resolveSort($request, self::SORTABLE_COLUMNS);

        return $this->paginationQuery([], $this->resolvePerPage($request)) + $this->sortQuery($sort);
    }
}
