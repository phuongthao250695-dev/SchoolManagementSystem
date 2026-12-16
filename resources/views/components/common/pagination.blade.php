{{--
    Pagination dùng chung cho mọi module.

    Cách dùng:
        @include('components.common.pagination', ['paginator' => $items])

    Tham số:
        paginator      (bắt buộc) Illuminate\Contracts\Pagination\LengthAwarePaginator
        perPageOptions (tùy chọn) array<int>, mặc định config('pagination.per_page_options')
        onEachSide     (tùy chọn) int, mặc định config('pagination.on_each_side')

    Query parameters (search, filter, sort...) được lấy từ chính paginator,
    nên Controller cần gọi ->withQueryString() hoặc ->appends([...]).
--}}
@pushOnce('styles')
    <link rel="stylesheet" href="{{ asset('css/pagination.css') }}">
@endPushOnce
@pushOnce('scripts')
    <script src="{{ asset('js/pagination.js') }}" defer></script>
@endPushOnce

@if ($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $paginator->total() > 0)
    @php
        $perPageParam = config('pagination.per_page_param', 'per_page');

        // Danh sách lựa chọn per_page (luôn chứa giá trị hiện tại)
        $perPageOptions = collect($perPageOptions ?? config('pagination.per_page_options', [1, 2, 5, 10, 20, 50, 100]))
            ->push($paginator->perPage())
            ->map(fn ($value) => (int) $value)
            ->filter(fn ($value) => $value > 0)
            ->unique()
            ->sort()
            ->values();

        // Danh sách số trang (bỏ phần tử Previous/Next do Laravel tạo sẵn, tự render bên dưới)
        $pageLinks = $paginator->onEachSide($onEachSide ?? config('pagination.on_each_side', 1))
            ->linkCollection()
            ->slice(1, -1);

        // Query hiện tại của paginator -> hidden input cho form per_page (bỏ page & per_page)
        parse_str((string) parse_url($paginator->url(1), PHP_URL_QUERY), $currentQuery);
        unset($currentQuery[$paginator->getPageName()], $currentQuery[$perPageParam]);
        $hiddenFields = collect(explode('&', http_build_query($currentQuery)))
            ->filter()
            ->map(function ($pair) {
                [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');

                return ['name' => urldecode($name), 'value' => urldecode($value)];
            });

        $selectId = 'pagination-per-page-' . $paginator->getPageName();
    @endphp

    <nav class="pagination-bar" aria-label="Pagination">
        <div class="pagination-summary">
            <form method="GET" action="{{ $paginator->path() }}" class="pagination-per-page">
                @foreach ($hiddenFields as $field)
                    <input type="hidden" name="{{ $field['name'] }}" value="{{ $field['value'] }}">
                @endforeach
                <label for="{{ $selectId }}" class="mb-0">Show</label>
                <select id="{{ $selectId }}" name="{{ $perPageParam }}" class="form-select form-select-sm js-pagination-per-page">
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}" @selected($option === $paginator->perPage())>{{ $option }}</option>
                    @endforeach
                </select>
                <span>items</span>
                <noscript>
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Apply</button>
                </noscript>
            </form>

            <span class="pagination-info">
                Showing <strong>{{ $paginator->firstItem() ?? 0 }}</strong>-<strong>{{ $paginator->lastItem() ?? 0 }}</strong>
                of <strong>{{ $paginator->total() }}</strong>
            </span>
        </div>

        @if ($paginator->hasPages())
            <ul class="pagination pagination-sm">
                {{-- Previous --}}
                @if ($paginator->onFirstPage())
                    <li class="page-item disabled" aria-disabled="true">
                        <span class="page-link"><i class="bi bi-chevron-left"></i><span class="pagination-nav-text">Previous</span></span>
                    </li>
                @else
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev"><i class="bi bi-chevron-left"></i><span class="pagination-nav-text">Previous</span></a>
                    </li>
                @endif

                {{-- Số trang --}}
                @foreach ($pageLinks as $link)
                    @if ($link['url'] === null)
                        <li class="page-item disabled pagination-ellipsis" aria-disabled="true">
                            <span class="page-link">{{ $link['label'] }}</span>
                        </li>
                    @elseif ($link['active'])
                        <li class="page-item active pagination-number" aria-current="page">
                            <span class="page-link">{{ $link['label'] }}</span>
                        </li>
                    @else
                        <li class="page-item pagination-number">
                            <a class="page-link" href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                        </li>
                    @endif
                @endforeach

                {{-- Next --}}
                @if ($paginator->hasMorePages())
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next"><span class="pagination-nav-text">Next</span><i class="bi bi-chevron-right"></i></a>
                    </li>
                @else
                    <li class="page-item disabled" aria-disabled="true">
                        <span class="page-link"><span class="pagination-nav-text">Next</span><i class="bi bi-chevron-right"></i></span>
                    </li>
                @endif
            </ul>
        @endif
    </nav>
@endif
