@extends('layouts.admin')

@section('title', 'Create Class')

@section('content')

    <form id="classCreateForm" method="POST" action="{{ route('classes/store') }}" novalidate>
        @csrf
        {{-- per_page + sort của danh sách classes, giữ lại khi quay về /classes --}}
        @foreach ($listQuery as $queryName => $queryValue)
            <input type="hidden" name="{{ $queryName }}" value="{{ $queryValue }}">
        @endforeach

        <div class="row g-4">
            <div class="col-12">
                <section class="card panel-card">
                    <div class="card-header panel-header">
                        <h3 class="panel-title mb-0"><i class="bi bi-easel me-2"></i>Class Information</h3>
                    </div>
                    <div class="card-body px-4 py-3">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="class_code" class="form-label small fw-semibold text-body-secondary">
                                    Class Code <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="class_code" name="class_code" value="{{ old('class_code') }}" maxlength="50"
                                       class="form-control @error('class_code') is-invalid @enderror" placeholder="Enter class code">
                                @error('class_code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="class_name" class="form-label small fw-semibold text-body-secondary">
                                    Class Name <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="class_name" name="class_name" value="{{ old('class_name') }}" maxlength="100"
                                       class="form-control @error('class_name') is-invalid @enderror" placeholder="Enter class name">
                                @error('class_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="grade_level" class="form-label small fw-semibold text-body-secondary">
                                    Grade Level <span class="text-danger">*</span>
                                </label>
                                <select id="grade_level" name="grade_level" class="form-select @error('grade_level') is-invalid @enderror">
                                    <option value="">-- Select grade level --</option>
                                    @foreach (\App\Enums\MClassGradeLevel::cases() as $level)
                                        <option value="{{ $level->value }}" @selected((string) old('grade_level') === (string) $level->value)>{{ $level->label() }}</option>
                                    @endforeach
                                </select>
                                @error('grade_level')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="school_year" class="form-label small fw-semibold text-body-secondary">
                                    School Year <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="school_year" name="school_year" value="{{ old('school_year') }}" maxlength="20"
                                       class="form-control @error('school_year') is-invalid @enderror" placeholder="e.g. 2026-2027">
                                @error('school_year')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-12">
                <section class="card panel-card">
                    <div class="card-header panel-header">
                        <h3 class="panel-title mb-0"><i class="bi bi-person-badge me-2"></i>Homeroom Teacher</h3>
                    </div>
                    <div class="card-body px-4 py-3">
                        <div class="row g-3">
                            <div class="col-4">
                                <span class="form-label small fw-semibold text-body-secondary d-block">Search Teacher</span>
                                @include('components.common.select2', [
                                    'id' => 'teacherSelect',
                                    'url' => route('classes/teacher-options'),
                                    'placeholder' => '-- Search by teacher name or code --',
                                    'searchPlaceholder' => 'Enter teacher name or code',
                                ])
                            </div>
                            <div class="col-12">
                                <span class="form-label small fw-semibold text-body-secondary d-block">Selected Homeroom Teacher</span>
                                {{-- Giá trị submit: teachers.id được chọn bằng radio ở danh sách bên dưới (rỗng = không có GVCN) --}}
                                <input type="hidden" id="homeroomTeacherId" name="homeroom_teacher_id" value="{{ old('homeroom_teacher_id') }}">
                                <input type="hidden" id="homeroomTeacherLabel" name="homeroom_teacher_label" value="{{ old('homeroom_teacher_label') }}">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span id="selectedTeacherText" class="fw-semibold {{ old('homeroom_teacher_id') ? '' : 'text-body-secondary' }}">
                                        {{ old('homeroom_teacher_id') ? (old('homeroom_teacher_label') ?: old('homeroom_teacher_id')) : 'None' }}
                                    </span>
                                    <button id="btnClearTeacher" type="button" class="btn btn-sm btn-outline-secondary {{ old('homeroom_teacher_id') ? '' : 'd-none' }}">
                                        <i class="bi bi-x-lg me-1"></i>Clear
                                    </button>
                                </div>
                                @error('homeroom_teacher_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </form>

    <section class="card panel-card mt-4">
        <div class="card-header panel-header">
            <h3 class="panel-title mb-0">
                Teachers List
                <span id="teacherTotal" class="badge rounded-pill status-badge status-closed ms-1">{{ $teachers->total() }}</span>
            </h3>
        </div>
        <div id="teacherListWrapper" class="list-loading-wrapper">
            <div id="teacherListAlert" class="alert alert-danger m-3 d-none" role="alert"></div>
            <div id="teacherListContent">
                @include('classes.partials.teacher-list', ['selectedTeacherId' => old('homeroom_teacher_id')])
            </div>
            <div id="teacherListLoading" class="list-loading-overlay d-none">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    </section>

    <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
        <a href="{{ route('classes', $listQuery) }}" class="btn btn-outline-secondary">
            <i class="bi bi-x-lg me-1"></i>Cancel
        </a>
        <button id="btnSaveClass" type="submit" form="classCreateForm" class="btn btn-primary">
            <i class="bi bi-floppy me-1"></i>Save
        </button>
    </div>
@endsection

@push('scripts')
<script>
    $(function () {
        const $form = $('#classCreateForm');
        const $select = $('#teacherSelect');
        const $teacherId = $('#homeroomTeacherId');
        const $teacherLabel = $('#homeroomTeacherLabel');
        const $selectedText = $('#selectedTeacherText');
        const $btnClear = $('#btnClearTeacher');
        const $wrapper = $('#teacherListWrapper');
        const $content = $('#teacherListContent');
        const $loading = $('#teacherListLoading');
        const $alert = $('#teacherListAlert');
        const $total = $('#teacherTotal');

        // Điều kiện hiện tại của danh sách teacher
        let listParams = { keyword: '', teacher_id: '', per_page: '', page: 1 };
        let listXhr = null;

        // Load danh sách teacher bằng AJAX (không reload page, không mất dữ liệu đang nhập)
        function loadTeachers(params) {
            listParams = $.extend({}, listParams, params);

            if (listXhr) {
                listXhr.abort(); // hủy một request AJAX đang chạy
            }

            listXhr = $.ajax({
                url: "{{ route('classes/teacher-list') }}",
                type: 'POST',
                data: $.extend({}, listParams, { selected_teacher_id: $teacherId.val() }),
                dataType: 'json',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                beforeSend: function () {
                    $alert.addClass('d-none').text('');
                    $loading.removeClass('d-none');
                },
                success: function (res) {
                    if (res.success) {
                        $content.html(res.html);
                        $total.text(res.total);
                    } else {
                        $alert.text(res.message || 'Unable to load teachers.').removeClass('d-none');
                    }
                },
                error: function (xhr, status) {
                    if (status === 'abort') {
                        return;
                    }
                    let message = 'An error occurred while loading teachers. Please try again.';
                    if (xhr.status === 422 && xhr.responseJSON?.errors) {
                        message = Object.values(xhr.responseJSON.errors).flat().join(' ');
                    } else if (xhr.status === 419) {
                        message = 'Your session has expired. Please refresh the page.';
                    } else if (xhr.responseJSON?.message) {
                        message = xhr.responseJSON.message;
                    }
                    $alert.text(message).removeClass('d-none');
                },
                complete: function (xhr, status) {
                    if (status === 'abort') {
                        return;
                    }
                    listXhr = null;
                    $loading.addClass('d-none');
                }
            });
        }

        // Cập nhật giáo viên chủ nhiệm được chọn (id rỗng = không có GVCN)
        function setHomeroomTeacher(id, label) {
            $teacherId.val(id || '');
            $teacherLabel.val(id ? label : '');
            $selectedText.text(id ? label : 'None').toggleClass('text-body-secondary', !id);
            $btnClear.toggleClass('d-none', !id);
        }

        // ---- Select2 -> lọc danh sách teacher ----
        // Gõ keyword: lọc theo teachers.full_name hoặc teachers.teacher_code
        $select.on('select2:search', function (e, keyword) {
            loadTeachers({ keyword: keyword, teacher_id: '', page: 1 });
        });
        // Chọn 1 teacher: chỉ hiển thị teacher đó
        $select.on('select2:select', function (e, item) {
            loadTeachers({ keyword: '', teacher_id: item.id, page: 1 });
        });
        // Xóa lựa chọn: hiển thị lại toàn bộ
        $select.on('select2:clear', function () {
            loadTeachers({ keyword: '', teacher_id: '', page: 1 });
        });

        // ---- Chọn giáo viên chủ nhiệm bằng radio ----
        $content.on('change', '.js-teacher-radio', function () {
            if (this.checked && !this.disabled) {
                setHomeroomTeacher(this.value, $(this).data('label'));
            }
        });
        // Click vào dòng (không phải dòng bị disable) cũng chọn radio
        $content.on('click', '.js-teacher-row', function (e) {
            if (!$(e.target).is('.js-teacher-radio')) {
                $(this).find('.js-teacher-radio').prop('checked', true).trigger('change');
            }
        });

        $btnClear.on('click', function () {
            setHomeroomTeacher('', '');
            $content.find('.js-teacher-radio').prop('checked', false);
        });

        // ---- Phân trang danh sách teacher bằng AJAX ----
        $content.on('click', '.pagination a.page-link', function (e) {
            e.preventDefault();
            const query = new URL(this.href, window.location.origin).searchParams;
            loadTeachers({ page: query.get('page') || 1, per_page: query.get('per_page') || '' });
        });
        // Đổi số item/trang: chặn pagination.js submit form (reload page), gọi AJAX thay thế
        $wrapper.on('change', '.js-pagination-per-page', function (e) {
            e.stopPropagation();
            loadTeachers({ per_page: $(this).val(), page: 1 });
        });
        $wrapper.on('submit', '.pagination-per-page', function (e) {
            e.preventDefault();
        });

        // Chặn submit lặp khi bấm Save nhiều lần
        $form.on('submit', function () {
            $('#btnSaveClass').prop('disabled', true);
        });
    });
</script>
@endpush
