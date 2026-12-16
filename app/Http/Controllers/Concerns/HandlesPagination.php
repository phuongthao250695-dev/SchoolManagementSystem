<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Xử lý tham số phân trang dùng chung cho mọi Controller.
 * Cấu hình tại config/pagination.php.
 */
trait HandlesPagination
{
    /**
     * Lấy per_page hợp lệ từ request.
     * Giá trị không nằm trong whitelist (vd: 7, 1000, "abc") sẽ trả về giá trị mặc định.
     */
    protected function resolvePerPage(Request $request): int
    {
        $default = (int) config('pagination.default_per_page', 10);
        $options = array_map('intval', config('pagination.per_page_options', [$default]));
        $value = filter_var(
            $request->input(config('pagination.per_page_param', 'per_page')),
            FILTER_VALIDATE_INT
        );

        return in_array($value, $options, true) ? $value : $default;
    }

    /**
     * Lấy trạng thái sort hợp lệ từ request (?sort=...&direction=asc|desc).
     *
     * @param  array<string, string>  $sortable  sort param => cột database (vd: 'name' => 'u.name')
     * @return array{sort: ?string, direction: ?string, column: ?string}
     */
    protected function resolveSort(Request $request, array $sortable): array
    {
        $sort = $request->input('sort');
        $direction = strtolower((string) $request->input('direction'));

        if (!is_string($sort) || !array_key_exists($sort, $sortable) || !in_array($direction, ['asc', 'desc'], true)) {
            return ['sort' => null, 'direction' => null, 'column' => null];
        }

        return ['sort' => $sort, 'direction' => $direction, 'column' => $sortable[$sort]];
    }

    /**
     * Query parameters sort cần giữ lại trên link phân trang (rỗng nếu đang dùng thứ tự mặc định).
     *
     * @param  array{sort: ?string, direction: ?string}  $sort
     * @return array<string, string>
     */
    protected function sortQuery(array $sort): array
    {
        return $sort['sort'] ? ['sort' => $sort['sort'], 'direction' => $sort['direction']] : [];
    }

    /**
     * Trang yêu cầu vượt quá trang cuối (vd: ?page=999) -> redirect về trang cuối,
     * giữ nguyên query parameters của paginator. Trả về null nếu trang hợp lệ.
     * lastPage() luôn >= 1 nên khi không có dữ liệu sẽ về trang 1.
     */
    protected function redirectIfPageOutOfRange(LengthAwarePaginator $paginator): ?RedirectResponse
    {
        if ($paginator->currentPage() <= $paginator->lastPage()) {
            return null;
        }

        return redirect()->to($paginator->url($paginator->lastPage()));
    }

    /**
     * Query parameters cần giữ lại trên link phân trang:
     * các điều kiện lọc có giá trị + per_page.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function paginationQuery(array $filters, int $perPage): array
    {
        $filters = array_filter($filters, fn ($value) => $value !== null && $value !== '');

        // return $filters + [config('pagination.per_page_param', 'per_page') => $perPage];
        return [config('pagination.per_page_param', 'per_page') => $perPage];
    }
}
