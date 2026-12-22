@extends('layouts.admin')

@section('title', 'Classes List')

@section('content')

    <section class="card panel-card mb-4">
        <div class="card-header panel-header">
            <h3 class="panel-title mb-0"><i class="bi bi-search me-2"></i>Search Classes</h3>
        </div>
        <div class="card-body px-4 py-3">
            <form id="classSearchForm" method="POST" action="{{ route('classes/search') }}">
                @csrf
                <input type="hidden" name="{{ config('pagination.per_page_param') }}" value="{{ $classes->perPage() }}">
                <input type="hidden" name="sort" value="{{ request('sort') }}">
                <input type="hidden" name="direction" value="{{ request('direction') }}">
                <div class="row g-3">
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_class_code" class="form-label small fw-semibold text-body-secondary">Class Code</label>
                        <input type="text" id="search_class_code" name="class_code" value="{{ old('class_code', $search['class_code'] ?? '') }}" class="form-control" placeholder="Enter Class Code">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_class_name" class="form-label small fw-semibold text-body-secondary">Class Name</label>
                        <input type="text" id="search_class_name" name="class_name" value="{{ old('class_name', $search['class_name']  ?? '') }}" class="form-control" placeholder="Enter Class Name">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_grade_level" class="form-label small fw-semibold text-body-secondary">Grade Level</label>
                        <select id="search_grade_level" name="grade_level" class="form-select">
                            <option value="">-- All Grade Level --</option>
                            @foreach (\App\Enums\MClassGradeLevel::cases() as $level)
                                <option value="{{ $level->value }}" @selected((string) old('grade_level', $search['grade_level'] ?? '') === (string) $level->value)>{{ $level->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_school_year" class="form-label small fw-semibold text-body-secondary">Year</label>
                        <input type="text" id="search_school_year" name="school_year" value="{{ old('school_year', $search['school_year']  ?? '') }}" class="form-control" placeholder="Enter Year">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_teacher_code" class="form-label small fw-semibold text-body-secondary">Teacher Code</label>
                        <input type="text" id="search_teacher_code" name="teacher_code" value="{{ old('teacher_code', $search['teacher_code']  ?? '') }}" class="form-control" placeholder="Enter Teacher Code">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_full_name" class="form-label small fw-semibold text-body-secondary">Teacher Name</label>
                        <input type="text" id="search_full_name" name="full_name" value="{{ old('full_name', $search['full_name'] ?? '') }}" class="form-control" placeholder="Enter Teacher Name">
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

    {{-- ===== Bảng danh sách classes ===== --}}
    <section class="card panel-card">
        <div class="card-header panel-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h3 class="panel-title mb-0">
                Classes List
                <span id="classTotal" class="badge rounded-pill status-badge status-closed ms-1">{{ $classes->total() }}</span>
            </h3>
            {{-- Giữ per_page + sort để quay lại đúng danh sách sau khi thêm --}}
            <a href="{{ route('classes/create', array_filter([config('pagination.per_page_param') => $classes->perPage(), 'sort' => request('sort'), 'direction' => request('direction')])) }}" class="btn btn-primary">
                <i class="bi bi-person-plus-fill me-1"></i>Add Class
            </a>
        </div>
        <div id="classListWrapper" class="list-loading-wrapper">
            <div id="classListAlert" class="alert alert-danger m-3 d-none" role="alert"></div>
            <div id="classListContent">
                @include('classes.partials.class-list')
            </div>
            <div id="classListLoading" class="list-loading-overlay d-none">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    </section>

    {{-- Đặt ngoài #classListContent để không bị mất khi nạp lại danh sách bằng AJAX --}}
    @include('components.common.confirm-popup')
    @include('classes.partials.delete-script')
@endsection

@push('scripts')
<script>
    $(function () {
        const $form = $('#classSearchForm');
        const $buttons = $('#btnSearch, #btnResetSearch');
        const $content = $('#classListContent');
        const $loading = $('#classListLoading');
        const $alert = $('#classListAlert');
        const $total = $('#classTotal');

        // Gửi CSRF token theo chuẩn Laravel cho mọi request AJAX
        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
        });

        // Function AJAX dùng chung cho Search và Reset Search
        function searchClasses() {
            $.ajax({
                url: "{{ route('classes/search') }}",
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
                    let message = 'An error occurred while searching users. Please try again.';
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
        $('#btnSearch').on('click', searchClasses);

        // Nhấn Enter trong input cũng chạy AJAX search thay vì submit form
        $form.on('submit', function (e) {
            e.preventDefault();
            searchClasses();
        });

        // Reset: xóa giá trị các field (giữ nguyên CSRF/hidden input) rồi gửi lại
        $('#btnResetSearch').on('click', function () {
            $form.find('input, select').not('[type="hidden"]').val('');
            searchClasses();
        });
    });
</script>
@endpush
