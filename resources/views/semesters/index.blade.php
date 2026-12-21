@extends('layouts.admin')

@section('title', 'Semesters List')

@section('content')

    <section class="card panel-card mb-4">
        <div class="card-header panel-header">
            <h3 class="panel-title mb-0"><i class="bi bi-search me-2"></i>Search Semesters</h3>
        </div>
        <div class="card-body px-4 py-3">
            <form id="semesterSearchForm" method="POST" action="{{ route('semesters/search') }}">
                @csrf
                <input type="hidden" name="{{ config('pagination.per_page_param') }}" value="{{ $semesters->perPage() }}">
                <input type="hidden" name="sort" value="{{ request('sort') }}">
                <input type="hidden" name="direction" value="{{ request('direction') }}">
                <div class="row g-3">
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_name" class="form-label small fw-semibold text-body-secondary">Name</label>
                        <input type="text" id="search_name" name="name" value="{{ $search['name'] ?? '' }}" class="form-control" placeholder="Enter Name">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_school_year" class="form-label small fw-semibold text-body-secondary">School Year</label>
                        <input type="text" id="search_school_year" name="school_year" value="{{ $search['school_year'] ?? '' }}" class="form-control" placeholder="Enter School Year">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_start_date" class="form-label small fw-semibold text-body-secondary">Start Date</label>
                        <input type="text" id="search_start_date" name="start_date" value="{{ $search['start_date'] ?? '' }}" class="form-control js-datepicker">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_end_date" class="form-label small fw-semibold text-body-secondary">End Date</label>
                        <input type="text" id="search_end_date" name="end_date" value="{{ $search['end_date'] ?? '' }}" class="form-control js-datepicker">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_status" class="form-label small fw-semibold text-body-secondary">Status</label>
                        <select id="search_status" name="status" class="form-select">
                            <option value="">-- All statuses --</option>
                            @foreach (\App\Enums\SemesterStatus::cases() as $statusEnum)
                                <option value="{{ $statusEnum->value }}" @selected((string) ($search['status'] ?? '') === (string) $statusEnum->value)>{{ $statusEnum->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
                    <button id="btnResetSearch" type="button" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Search
                    </button>
                    <button id="btnSearch" type="button" class="btn btn-primary">
                        <i class="bi bi-search me-1"></i>Search
                    </button>
                </div>
            </form>
        </div>
    </section>

    {{-- ===== Bảng danh sách semesters ===== --}}
    <section class="card panel-card">
        <div class="card-header panel-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h3 class="panel-title mb-0">
                Semesters List
                <span id="semesterTotal" class="badge rounded-pill status-badge status-closed ms-1">{{ $semesters->total() }}</span>
            </h3>
            {{-- Giữ per_page + sort để quay lại đúng danh sách sau khi thêm --}}
            <a href="{{ route('semesters/create', array_filter([config('pagination.per_page_param') => $semesters->perPage(), 'sort' => request('sort'), 'direction' => request('direction')])) }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Add Semester
            </a>
        </div>
        <div id="semesterListWrapper" class="list-loading-wrapper">
            <div id="semesterListAlert" class="alert alert-danger m-3 d-none" role="alert"></div>
            <div id="semesterListContent">
                @include('semesters.partials.semester-list')
            </div>
            <div id="semesterListLoading" class="list-loading-overlay d-none">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    </section>

    @include('components.common.confirm-popup')
@endsection

@push('scripts')
<script>
    $(function () {
        const $form = $('#semesterSearchForm');
        const $buttons = $('#btnSearch, #btnResetSearch');
        const $content = $('#semesterListContent');
        const $loading = $('#semesterListLoading');
        const $alert = $('#semesterListAlert');
        const $total = $('#semesterTotal');

        // Gửi CSRF token theo chuẩn Laravel cho mọi request AJAX
        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
        });

        // Function AJAX dùng chung cho Search và Reset Search
        function searchSemesters() {
            $.ajax({
                url: "{{ route('semesters/search') }}",
                type: 'POST',
                data: new FormData($form[0]),
                dataType: 'json',
                processData: false,
                contentType: false,
                beforeSend: function () {
                    $alert.addClass('d-none').text('');
                    $loading.removeClass('d-none');
                    $buttons.prop('disabled', true);
                },
                success: function (res) {
                    if (res.success) {
                        $content.html(res.html);
                        $total.text(res.total);
                        // Đồng bộ URL với điều kiện tìm kiếm để F5 / chuyển trang vẫn giữ bộ lọc
                        if (res.url) {
                            window.history.replaceState(null, '', res.url);
                        }
                    } else {
                        $alert.text(res.message || 'Search failed.').removeClass('d-none');
                    }
                },
                error: function (xhr) {
                    let message = 'An error occurred while searching semesters. Please try again.';
                    if (xhr.status === 422 && xhr.responseJSON?.errors) {
                        message = Object.values(xhr.responseJSON.errors).flat().join(' ');
                    } else if (xhr.status === 419) {
                        message = 'Your session has expired. Please refresh the page.';
                    } else if (xhr.responseJSON?.message) {
                        message = xhr.responseJSON.message;
                    }
                    $alert.text(message).removeClass('d-none');
                },
                complete: function () {
                    // Chạy cả khi thành công lẫn thất bại
                    $loading.addClass('d-none');
                    $buttons.prop('disabled', false);
                }
            });
        }

        // Search: lấy dữ liệu form hiện tại và gửi đi (không submit form thông thường)
        $('#btnSearch').on('click', searchSemesters);

        // Nhấn Enter trong input cũng chạy AJAX search thay vì submit form
        $form.on('submit', function (e) {
            e.preventDefault();
            searchSemesters();
        });

        // Reset: xóa giá trị các field (giữ nguyên CSRF/hidden input) rồi gửi lại
        $('#btnResetSearch').on('click', function () {
            $form.find('input').not('[type="hidden"], .js-datepicker').val('');
            // Status quay về mặc định là Active
            $('#search_status').val('{{ \App\Enums\SemesterStatus::Active->value }}');
            // Giá trị ngày nằm trong hidden input nên phải xóa qua datepicker
            $form.find('.js-datepicker').datepicker('clearDates');
            searchSemesters();
        });
    });
</script>
@endpush
