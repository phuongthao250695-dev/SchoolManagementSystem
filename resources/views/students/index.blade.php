@extends('layouts.admin')

@section('title', 'Students List')

@section('content')

    <section class="card panel-card mb-4">
        <div class="card-header panel-header">
            <h3 class="panel-title mb-0"><i class="bi bi-search me-2"></i>Search Students</h3>
        </div>
        <div class="card-body px-4 py-3">
            <form id="studentSearchForm" method="POST" action="{{ route('students/search') }}">
                @csrf
                <input type="hidden" name="{{ config('pagination.per_page_param') }}" value="{{ $students->perPage() }}">
                <input type="hidden" name="sort" value="{{ request('sort') }}">
                <input type="hidden" name="direction" value="{{ request('direction') }}">
                <div class="row g-3">
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_student_code" class="form-label small fw-semibold text-body-secondary">Student Code</label>
                        <input type="text" id="search_student_code" name="student_code" value="{{ old('student_code', $search['student_code'] ?? '') }}" class="form-control" placeholder="Enter Student Code">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_full_name" class="form-label small fw-semibold text-body-secondary">Full Name</label>
                        <input type="text" id="search_full_name" name="full_name" value="{{ old('full_name', $search['full_name'] ?? '') }}" class="form-control" placeholder="Enter Full Name">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_gender" class="form-label small fw-semibold text-body-secondary">Gender</label>
                        <select id="search_gender" name="gender" class="form-select">
                            <option value="">-- All genders --</option>
                            @foreach (\App\Enums\StudentGender::cases() as $gender)
                                <option value="{{ $gender->value }}" @selected(old('gender', $search['gender'] ?? '') === $gender->value)>{{ $gender->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_address" class="form-label small fw-semibold text-body-secondary">Address</label>
                        <input type="text" id="search_address" name="address" value="{{ old('address', $search['address'] ?? '') }}" class="form-control" placeholder="Enter Address">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <span class="form-label small fw-semibold text-body-secondary d-block">Class</span>
                        @include('components.common.select2', [
                            'id' => 'classSelect',
                            'name' => 'class_id',
                            'url' => route('students/class-options'),
                            'value' => $selectedClass['id'] ?? '',
                            'text' => $selectedClass['text'] ?? '',
                            'placeholder' => '-- All classes --',
                            'searchPlaceholder' => 'Enter class name or code',
                        ])
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <span class="form-label small fw-semibold text-body-secondary d-block">Delete Flag</span>
                        @foreach (['all' => 'All', '0' => 'Active', '1' => 'Inactive'] as $value => $label)
                            <div class="form-check form-check-inline">
                                <input type="radio" id="search_del_flg_{{ $value }}" name="del_flg" value="{{ $value }}" class="form-check-input"
                                    @checked((string) old('del_flg', $search['del_flg'] ?? 'all') === (string) $value)>
                                <label for="search_del_flg_{{ $value }}" class="form-check-label">{{ $label }}</label>
                            </div>
                        @endforeach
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

    {{-- ===== Bảng danh sách students ===== --}}
    <section class="card panel-card">
        <div class="card-header panel-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h3 class="panel-title mb-0">
                Students List
                <span id="studentTotal" class="badge rounded-pill status-badge status-closed ms-1">{{ $students->total() }}</span>
            </h3>
            {{-- Giữ per_page + sort để quay lại đúng danh sách sau khi thêm --}}
            <a href="{{ route('students/create', array_filter([config('pagination.per_page_param') => $students->perPage(), 'sort' => request('sort'), 'direction' => request('direction')])) }}" class="btn btn-primary">
                <i class="bi bi-person-plus-fill me-1"></i>Add Student
            </a>
        </div>
        <div id="studentListWrapper" class="list-loading-wrapper">
            <div id="studentListAlert" class="alert alert-danger m-3 d-none" role="alert"></div>
            <div id="studentListContent">
                @include('students.partials.student-list')
            </div>
            <div id="studentListLoading" class="list-loading-overlay d-none">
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
        const $form = $('#studentSearchForm');
        const $buttons = $('#btnSearch, #btnResetSearch');
        const $content = $('#studentListContent');
        const $loading = $('#studentListLoading');
        const $alert = $('#studentListAlert');
        const $total = $('#studentTotal');

        // Gửi CSRF token theo chuẩn Laravel cho mọi request AJAX
        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
        });

        // Function AJAX dùng chung cho Search và Reset Search
        function searchStudents() {
            $.ajax({
                url: "{{ route('students/search') }}",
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
                    let message = 'An error occurred while searching students. Please try again.';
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
        $('#btnSearch').on('click', searchStudents);

        // Nhấn Enter trong input cũng chạy AJAX search thay vì submit form
        $form.on('submit', function (e) {
            e.preventDefault();
            searchStudents();
        });

        // Reset: xóa giá trị các field (giữ nguyên CSRF/hidden input) rồi gửi lại
        $('#btnResetSearch').on('click', function () {
            // Bỏ qua radio: val('') sẽ ghi đè value của radio
            $form.find('input, select').not('[type="hidden"], [type="radio"]').val('');
            $('#search_del_flg_all').prop('checked', true);
            // Giá trị select2 nằm trong hidden input nên phải xóa riêng
            window.CommonSelect2.clear('#classSelect');
            searchStudents();
        });
    });
</script>
@endpush
