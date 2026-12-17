<?php

namespace App\Http\Controllers\Classes;

use App\Models\MClass;
use App\Models\SearchHistory;
use App\Http\Controllers\Controller;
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

class ClassController extends Controller
{
    protected $mClass;

    private const SORTABLE_COLUMNS = [
        'class_code'            => 'c.class_code',
        'class_name'            => 'c.class_name',
        'grade_level'           => 'c.grade_level',
        'school_year'           => 'c.school_year',
        'teacher_code'          => 't.teacher_code',
        'full_name'             => 't.full_name',
    ];

    public function __construct()
    {
        $this->mClass = new mClass();
    }
    /**
     * List Classes
     */
    public function index(Request $request): View|RedirectResponse
    {
        // search conditions
        $searchHistory = new SearchHistory();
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
            $searchHistory = new SearchHistory();
            $searchHistory->saveSearchConditions('classes', $params);
            $classes = $this->paginateClasses($params, $request);

            return response()->json([
                'success' => true,
                'total'   => $classes->total(),
                'message' => $classes->total() === 0 ? 'No classes found.' : null,
                'url'     => $classes->url(1),
                'html'    => view('classes.partials.class-list', ['classes' => $classes])->render(),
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
    private function paginateClasses(array $params, Request $request): LengthAwarePaginator
    {
        $perPage = $this->resolvePerPage($request);
        $sort = $this->resolveSort($request, self::SORTABLE_COLUMNS);

        return $this->mClass->paginateListClasses($params, $perPage, $sort['column'], $sort['direction'])
            ->withPath(route('classes'))
            ->appends($this->paginationQuery($params, $perPage) + $this->sortQuery($sort));
    }

}
