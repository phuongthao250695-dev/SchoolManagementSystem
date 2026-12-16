{{--
    Tiêu đề cột có sort dùng chung cho mọi bảng danh sách.

    Cách dùng:
        @include('components.common.sortable-th', ['paginator' => $items, 'field' => 'name', 'label' => 'Name'])

    Tham số:
        paginator (bắt buộc) LengthAwarePaginator - Controller cần ->appends() sort, direction (xem HandlesPagination::sortQuery)
        field     (bắt buộc) giá trị ?sort= (phải nằm trong whitelist của Controller)
        label     (bắt buộc) tên cột hiển thị
        class     (tùy chọn) class thêm cho <th>

    Click: chưa sort / DESC -> ASC, ASC -> DESC. Giữ nguyên query hiện tại (per_page...), reset page về 1.
--}}
@php
    // Query hiện tại của paginator (per_page, sort, direction...)
    parse_str((string) parse_url($paginator->url(1), PHP_URL_QUERY), $sortQuery);

    $currentDirection = ($sortQuery['sort'] ?? null) === $field ? ($sortQuery['direction'] ?? null) : null;

    $sortQuery['sort'] = $field;
    $sortQuery['direction'] = $currentDirection === 'asc' ? 'desc' : 'asc';
    unset($sortQuery[$paginator->getPageName()]);

    $sortIcon = match ($currentDirection) {
        'asc'   => 'bi-arrow-up',
        'desc'  => 'bi-arrow-down',
        default => 'bi-arrow-down-up',
    };
    $ariaSort = match ($currentDirection) {
        'asc'   => 'ascending',
        'desc'  => 'descending',
        default => 'none',
    };
@endphp
<th scope="col" class="{{ $class ?? '' }}" aria-sort="{{ $ariaSort }}">
    <a href="{{ $paginator->path() . '?' . http_build_query($sortQuery) }}" class="table-sort-link {{ $currentDirection ? 'active' : '' }}">
        {{ $label }}<i class="bi {{ $sortIcon }} table-sort-icon" aria-hidden="true"></i>
    </a>
</th>
