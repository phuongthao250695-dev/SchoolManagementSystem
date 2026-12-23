@extends('layouts.admin')

@section('title', 'Teaching Assignments List')

@section('content')

    <section class="card panel-card mb-4">
        <div class="card-header panel-header">
            <h3 class="panel-title mb-0"><i class="bi bi-search me-2"></i>Search Teaching Assignments</h3>
        </div>
        <div class="card-body px-4 py-3">
            <form id="teachingAssignmentSearchForm" method="POST" action="{{ route('teaching-assignments/search') }}">
                @csrf
                <input type="hidden" name="{{ config('pagination.per_page_param') }}" value="{{ $teachingAssignments->perPage() }}">
                <input type="hidden" name="sort" value="{{ request('sort') }}">
                <input type="hidden" name="direction" value="{{ request('direction') }}">
                <div class="row g-3">
                    <div class="col-12 col-md-6 col-xl-4">
                        <span class="form-label small fw-semibold text-body-secondary d-block">Teacher</span>
                        @include('components.common.select2', [
                            'id' => 'teacherSelect',
                            'name' => 'teacher_id',
                            'url' => route('teaching-assignments/teacher-options'),
                            'value' => $selected['teacher_id']['id'] ?? '',
                            'text' => $selected['teacher_id']['text'] ?? '',
                            'placeholder' => '-- All teachers --',
                            'searchPlaceholder' => 'Enter teacher name or code',
                        ])
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <span class="form-label small fw-semibold text-body-secondary d-block">Class</span>
                        @include('components.common.select2', [
                            'id' => 'classSelect',
                            'name' => 'class_id',
                            'url' => route('teaching-assignments/class-options'),
                            'value' => $selected['class_id']['id'] ?? '',
                            'text' => $selected['class_id']['text'] ?? '',
                            'placeholder' => '-- All classes --',
                            'searchPlaceholder' => 'Enter class name or code',
                        ])
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <span class="form-label small fw-semibold text-body-secondary d-block">Subject</span>
                        @include('components.common.select2', [
                            'id' => 'subjectSelect',
                            'name' => 'subject_id',
                            'url' => route('teaching-assignments/subject-options'),
                            'value' => $selected['subject_id']['id'] ?? '',
                            'text' => $selected['subject_id']['text'] ?? '',
                            'placeholder' => '-- All subjects --',
                            'searchPlaceholder' => 'Enter subject name or code',
                        ])
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <span class="form-label small fw-semibold text-body-secondary d-block">Active Semester</span>
                        @include('components.common.select2', [
                            'id' => 'semesterSelect',
                            'name' => 'active_semester_id',
                            'url' => route('teaching-assignments/semester-options'),
                            'value' => $selected['active_semester_id']['id'] ?? '',
                            'text' => $selected['active_semester_id']['text'] ?? '',
                            'placeholder' => '-- All active semesters --',
                            'searchPlaceholder' => 'Enter semester name or school year',
                        ])
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <span class="form-label small fw-semibold text-body-secondary d-block">Inactive Semester</span>
                        @include('components.common.select2', [
                            'id' => 'inactiveSemesterSelect',
                            'name' => 'inactive_semester_id',
                            'url' => route('teaching-assignments/inactive-semester-options'),
                            'value' => $selected['inactive_semester_id']['id'] ?? '',
                            'text' => $selected['inactive_semester_id']['text'] ?? '',
                            'placeholder' => '-- All inactive semesters --',
                            'searchPlaceholder' => 'Enter semester name or school year',
                        ])
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="search_grade_level" class="form-label small fw-semibold text-body-secondary">Level</label>
                        <select id="search_grade_level" name="grade_level" class="form-select">
                            <option value="">-- All levels --</option>
                            @foreach (\App\Enums\MClassGradeLevel::cases() as $level)
                                <option value="{{ $level->value }}" @selected((string) ($search['grade_level'] ?? '') === (string) $level->value)>{{ $level->label() }}</option>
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

    {{-- ===== Bảng danh sách teaching assignments ===== --}}
    <section class="card panel-card">
        <div class="card-header panel-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h3 class="panel-title mb-0">
                Teaching Assignments List
                <span id="teachingAssignmentTotal" class="badge rounded-pill status-badge status-closed ms-1">{{ $teachingAssignments->total() }}</span>
            </h3>
            {{-- Giữ per_page + sort để quay lại đúng danh sách sau khi thêm --}}
            <a href="{{ route('teaching-assignments/create', array_filter([config('pagination.per_page_param') => $teachingAssignments->perPage(), 'sort' => request('sort'), 'direction' => request('direction')])) }}" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i>Add Assignment
            </a>
        </div>
        <div id="teachingAssignmentListWrapper" class="list-loading-wrapper">
            <div id="teachingAssignmentListAlert" class="alert alert-danger m-3 d-none" role="alert"></div>
            <div id="teachingAssignmentListContent">
                @include('teaching-assignments.partials.teaching-assignment-list')
            </div>
            <div id="teachingAssignmentListLoading" class="list-loading-overlay d-none">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    $(function () {
        const $form = $('#teachingAssignmentSearchForm');
        const $buttons = $('#btnSearch, #btnResetSearch');
        const $content = $('#teachingAssignmentListContent');
        const $loading = $('#teachingAssignmentListLoading');
        const $alert = $('#teachingAssignmentListAlert');
        const $total = $('#teachingAssignmentTotal');
        // Semester mặc định (đang diễn ra) cho Reset Search, null nếu không có
        const defaultSemester = @json($defaultSemester);

        // Gửi CSRF token theo chuẩn Laravel cho mọi request AJAX
        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
        });

        // Function AJAX dùng chung cho Search và Reset Search
        function searchTeachingAssignments() {
            $.ajax({
                url: "{{ route('teaching-assignments/search') }}",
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
                    let message = 'An error occurred while searching teaching assignments. Please try again.';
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
                    $loading.addClass('d-none');
                    $buttons.prop('disabled', false);
                }
            });
        }

        $('#btnSearch').on('click', searchTeachingAssignments);

        // Nhấn Enter trong input cũng chạy AJAX search thay vì submit form
        $form.on('submit', function (e) {
            e.preventDefault();
            searchTeachingAssignments();
        });

        // Reset: xóa các điều kiện rồi đặt lại semester mặc định, sau đó gửi lại
        $('#btnResetSearch').on('click', function () {
            $form.find('input, select').not('[type="hidden"]').val('');
            // Giá trị select2 nằm trong hidden input nên phải xóa riêng
            $form.find('.js-select2').each(function () {
                window.CommonSelect2.clear(this);
            });

            if (defaultSemester) {
                const $semester = $('#semesterSelect');
                $semester.find('.js-select2-value').val(defaultSemester.id);
                $semester.find('.js-select2-text').text(defaultSemester.text).removeClass('select2-placeholder');
                $semester.find('.js-select2-clear').removeClass('d-none');
            }

            searchTeachingAssignments();
        });
    });
</script>
@endpush
