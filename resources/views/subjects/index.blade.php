@extends('layouts.admin')

@section('title', 'Subjects List')

@section('content')

    <section class="card panel-card mb-4">
        <div class="card-header panel-header">
            <h3 class="panel-title mb-0"><i class="bi bi-search me-2"></i>Search Subjects</h3>
        </div>
        <div class="card-body px-4 py-3">
            <form id="subjectSearchForm" method="POST" action="{{ route('subjects/search') }}">
                @csrf
                <input type="hidden" name="{{ config('pagination.per_page_param') }}" value="{{ $subjects->perPage() }}">
                <input type="hidden" name="sort" value="{{ request('sort') }}">
                <input type="hidden" name="direction" value="{{ request('direction') }}">
                <div class="row g-3">
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_code" class="form-label small fw-semibold text-body-secondary">Code</label>
                        <input type="text" id="search_code" name="code" value="{{ $search['code'] ?? '' }}" class="form-control" placeholder="Enter Code">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_name" class="form-label small fw-semibold text-body-secondary">Name</label>
                        <input type="text" id="search_name" name="name" value="{{ $search['name'] ?? '' }}" class="form-control" placeholder="Enter Name">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_description" class="form-label small fw-semibold text-body-secondary">Description</label>
                        <input type="text" id="search_description" name="description" value="{{ $search['description'] ?? '' }}" class="form-control" placeholder="Enter Description">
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

    {{-- ===== Bảng danh sách subjects ===== --}}
    <section class="card panel-card">
        <div class="card-header panel-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h3 class="panel-title mb-0">
                Subjects List
                <span id="subjectTotal" class="badge rounded-pill status-badge status-closed ms-1">{{ $subjects->total() }}</span>
            </h3>
            {{-- Giữ per_page + sort để quay lại đúng danh sách sau khi thêm --}}
            <a href="{{ route('subjects/create', array_filter([config('pagination.per_page_param') => $subjects->perPage(), 'sort' => request('sort'), 'direction' => request('direction')])) }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Add Subject
            </a>
        </div>
        <div id="subjectListWrapper" class="list-loading-wrapper">
            <div id="subjectListAlert" class="alert alert-danger m-3 d-none" role="alert"></div>
            <div id="subjectListContent">
                @include('subjects.partials.subject-list')
            </div>
            <div id="subjectListLoading" class="list-loading-overlay d-none">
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
        const $form = $('#subjectSearchForm');
        const $buttons = $('#btnSearch, #btnResetSearch');
        const $content = $('#subjectListContent');
        const $loading = $('#subjectListLoading');
        const $alert = $('#subjectListAlert');
        const $total = $('#subjectTotal');

        // Gửi CSRF token theo chuẩn Laravel cho mọi request AJAX
        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
        });

        // Function AJAX dùng chung cho Search và Reset Search
        function searchSubjects() {
            $.ajax({
                url: "{{ route('subjects/search') }}",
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
                    let message = 'An error occurred while searching subjects. Please try again.';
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
        $('#btnSearch').on('click', searchSubjects);

        // Nhấn Enter trong input cũng chạy AJAX search thay vì submit form
        $form.on('submit', function (e) {
            e.preventDefault();
            searchSubjects();
        });

        // Reset: xóa giá trị các field (giữ nguyên CSRF/hidden input) rồi gửi lại
        $('#btnResetSearch').on('click', function () {
            $form.find('input').not('[type="hidden"]').val('');
            searchSubjects();
        });
    });
</script>
@endpush
