@extends('layouts.admin')

@section('title', 'Users List')

@section('content')

    <section class="card panel-card mb-4">
        <div class="card-header panel-header">
            <h3 class="panel-title mb-0"><i class="bi bi-search me-2"></i>Search Users</h3>
        </div>
        <div class="card-body px-4 py-3">
            <form id="userSearchForm" method="POST" action="{{ route('users/search') }}">
            	@csrf
                <input type="hidden" name="{{ config('pagination.per_page_param') }}" value="{{ $users->perPage() }}">
                {{-- Giữ nguyên sort khi Search / Reset Search (giá trị không hợp lệ sẽ bị Controller bỏ qua) --}}
                <input type="hidden" name="sort" value="{{ request('sort') }}">
                <input type="hidden" name="direction" value="{{ request('direction') }}">
                <div class="row g-3">
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_name" class="form-label small fw-semibold text-body-secondary">Name</label>
                        <input type="text" id="search_name" name="name" value="{{ old('name', $search['name'] ?? '') }}" class="form-control" placeholder="Enter name">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_email" class="form-label small fw-semibold text-body-secondary">Email</label>
                        <input type="text" id="search_email" name="email" value="{{ old('email', $search['email']  ?? '') }}" class="form-control" placeholder="Enter email">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_role" class="form-label small fw-semibold text-body-secondary">Role</label>
                        <select id="search_role" name="role" class="form-select">
                            <option value="">-- All roles --</option>
                            @foreach (\App\Enums\UserRole::cases() as $role)
                                <option value="{{ $role->value }}" @selected(old('role', $search['role']  ?? '') === $role->value)>{{ $role->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_status" class="form-label small fw-semibold text-body-secondary">Status</label>
                        <select id="search_status" name="status" class="form-select">
                            <option value="">-- All statuses --</option>
                            <option value="0" @selected(old('status', $search['status']  ?? '') === '0')>Active</option>
                            <option value="1" @selected(old('status', $search['status']  ?? '') === '1')>Inactive</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_teacher_code" class="form-label small fw-semibold text-body-secondary">Teacher Code</label>
                        <input type="text" id="search_teacher_code" name="teacher_code" value="{{ old('teacher_code', $search['teacher_code']  ?? '') }}" class="form-control" placeholder="Enter teacher code">
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_employment_date" class="form-label small fw-semibold text-body-secondary">Employment Date</label>
                        <input type="text" id="search_employment_date" name="employment_date" value="{{ old('employment_date', $search['employment_date']  ?? '') }}" class="form-control js-datepicker">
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

    {{-- ===== Bảng danh sách users ===== --}}
    <section class="card panel-card">
        <div class="card-header panel-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h3 class="panel-title mb-0">
                Users List
                <span id="userTotal" class="badge rounded-pill status-badge status-closed ms-1">{{ $users->total() }}</span>
            </h3>
            <a href="{{ route('users/create') }}" class="btn btn-primary">
                <i class="bi bi-person-plus-fill me-1"></i>Add User
            </a>
        </div>
        <div id="userListWrapper" class="list-loading-wrapper">
            <div id="userListAlert" class="alert alert-danger m-3 d-none" role="alert"></div>
            <div id="userListContent">
                @include('users.partials.user-list')
            </div>
            <div id="userListLoading" class="list-loading-overlay d-none">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    </section>

    {{-- Popup confirm dùng chung (nút Delete trong user-list) - đặt ngoài #userListContent vì vùng này được nạp lại bằng AJAX --}}
    @include('components.common.confirm-popup')
@endsection

@push('scripts')
<script>
    $(function () {
        const $form = $('#userSearchForm');
        const $buttons = $('#btnSearch, #btnResetSearch');
        const $content = $('#userListContent');
        const $loading = $('#userListLoading');
        const $alert = $('#userListAlert');
        const $total = $('#userTotal');

        // Gửi CSRF token theo chuẩn Laravel cho mọi request AJAX
        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
        });

        // Function AJAX dùng chung cho Search và Reset Search
        function searchUsers() {
            $.ajax({
                url: "{{ route('users/search') }}",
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
        $('#btnSearch').on('click', searchUsers);

        // Nhấn Enter trong input cũng chạy AJAX search thay vì submit form
        $form.on('submit', function (e) {
            e.preventDefault();
            searchUsers();
        });

        // Reset: xóa giá trị các field (giữ nguyên CSRF/hidden input) rồi gửi lại
        $('#btnResetSearch').on('click', function () {
            $form.find('input, select').not('[type="hidden"]').val('');
            $form.find('.js-datepicker').datepicker('clearDates');
            searchUsers();
        });
    });
</script>
@endpush
