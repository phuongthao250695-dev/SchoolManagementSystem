@extends('layouts.admin')

@section('title', 'Edit Class')

@section('content')

    @php
        $homeroomTeacherId = old('homeroom_teacher_id', $homeroom_teacher_id ?? '');
        $hasTeacher = $homeroomTeacherId !== null && $homeroomTeacherId !== '';
        $genderLabel = \App\Enums\UserGender::tryFrom((string) ($gender ?? ''))?->label();
    @endphp

    <form id="classEditForm" method="POST" action="{{ route('classes/update') }}" novalidate>
        @csrf
        <input type="hidden" name="id" value="{{ old('id', $id ?? '') }}">
        {{-- per_page + sort của danh sách classes, giữ lại khi quay về /classes --}}
        @foreach ($listQuery as $queryName => $queryValue)
            <input type="hidden" name="{{ $queryName }}" value="{{ $queryValue }}">
        @endforeach

        <div class="row g-4">
            {{-- ===== Khu vực 1: thông tin class ===== --}}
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
                                <input type="text" id="class_code" name="class_code" value="{{ old('class_code', $class_code ?? '') }}" maxlength="50"
                                       class="form-control @error('class_code') is-invalid @enderror" placeholder="Enter class code">
                                @error('class_code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="class_name" class="form-label small fw-semibold text-body-secondary">
                                    Class Name <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="class_name" name="class_name" value="{{ old('class_name', $class_name ?? '') }}" maxlength="100"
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
                                        <option value="{{ $level->value }}" @selected((string) old('grade_level', $grade_level ?? '') === (string) $level->value)>{{ $level->label() }}</option>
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
                                <input type="text" id="school_year" name="school_year" value="{{ old('school_year', $school_year ?? '') }}" maxlength="20"
                                       class="form-control @error('school_year') is-invalid @enderror" placeholder="e.g. 2026">
                                @error('school_year')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            @if ($del_flg)
                                <div class="col-12 col-md-6">
                                    <label for="del_at" class="form-label small fw-semibold text-body-secondary">Deleted At</label>
                                    <input type="text" id="del_at" value="{{ formatDate($del_at) }}" class="form-control" disabled>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="del_by" class="form-label small fw-semibold text-body-secondary">Deleted By</label>
                                    <input type="text" id="del_by" value="{{ $del_by_name ?? '—' }}" class="form-control" disabled>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            </div>

            {{-- ===== Danh sách học sinh của class  ===== --}}
            <div class="col-12">
                <section class="card panel-card">
                    <div class="card-header panel-header d-flex align-items-center gap-2">
                        <h3 class="panel-title mb-0"><i class="bi bi-people me-2"></i>Students</h3>
                        <span class="badge rounded-pill text-bg-secondary">{{ count($students) }}</span>
                    </div>
                    @include('classes.partials.student-list', ['students' => $students])
                </section>
            </div>

            {{-- ===== Danh sách phân công giảng dạy của class (học kỳ đang diễn ra) ===== --}}
            <div class="col-12">
                <section class="card panel-card">
                    <div class="card-header panel-header d-flex align-items-center gap-2">
                        <button id="btnToggleAssignments" type="button" class="btn btn-sm btn-link p-0 text-decoration-none d-flex align-items-center gap-2"
                                aria-expanded="true" aria-controls="assignmentContent">
                            <i id="assignmentArrow" class="bi bi-chevron-down"></i>
                            <h3 class="panel-title mb-0"><i class="bi bi-journal-text me-2"></i>Assignments</h3>
                        </button>
                        <span class="badge rounded-pill text-bg-secondary">{{ count($assignments) }}</span>
                    </div>
                    <div id="assignmentContent">
                        @include('classes.partials.assignment-list', ['assignments' => $assignments])
                        <div class="px-4 py-3 border-top">
                            {{-- Submit form #assignmentChangeForm (không lồng form trong form edit) --}}
                            <button type="submit" form="assignmentChangeForm" class="btn btn-outline-primary"
                                    @disabled($del_flg || empty($currentSemesterId))>
                                <i class="bi bi-pencil-square me-1"></i>Change Assignments
                            </button>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ===== Lịch sử phân công giảng dạy của class (các học kỳ trước trong cùng năm học), mặc định đóng ===== --}}
            <div class="col-12">
                <section class="card panel-card">
                    <div class="card-header panel-header d-flex align-items-center gap-2">
                        <button id="btnToggleHistoryAssignments" type="button" class="btn btn-sm btn-link p-0 text-decoration-none d-flex align-items-center gap-2"
                                aria-expanded="false" aria-controls="historyAssignmentContent">
                            <i id="historyAssignmentArrow" class="bi bi-chevron-right"></i>
                            <h3 class="panel-title mb-0"><i class="bi bi-clock-history me-2"></i>Assignments History</h3>
                        </button>
                        <span class="badge rounded-pill text-bg-secondary">{{ count($historyAssignments) }}</span>
                    </div>
                    <div id="historyAssignmentContent" class="d-none">
                        @include('classes.partials.assignment-list', ['assignments' => $historyAssignments])
                    </div>
                </section>
            </div>

            {{-- ===== Khu vực 2: giáo viên chủ nhiệm (chỉ xem, không sửa) ===== --}}
            <div class="col-12">
                <section class="card panel-card">
                    <div class="card-header panel-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h3 class="panel-title mb-0"><i class="bi bi-person-badge me-2"></i>Homeroom Teacher</h3>
                        <div class="d-flex gap-2">
                            {{-- Change: mở popup chọn giáo viên (load danh sách bằng AJAX, không reload trang) --}}
                            <button id="btnChangeTeacher" type="button" class="btn btn-sm btn-outline-primary" @disabled($del_flg)>
                                <i class="bi bi-arrow-repeat me-1"></i>Change
                            </button>
                            <button id="btnRemoveTeacher" type="button" class="btn btn-sm btn-outline-danger {{ $hasTeacher ? '' : 'd-none' }}" @disabled($del_flg)>
                                <i class="bi bi-person-x me-1"></i>Remove
                            </button>
                        </div>
                    </div>
                    <div class="card-body px-4 py-3">
                        <input type="hidden" id="homeroomTeacherId" name="homeroom_teacher_id" value="{{ $hasTeacher ? $homeroomTeacherId : '' }}">
                        @error('homeroom_teacher_id')
                            <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                        @enderror
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="teacher_code" class="form-label small fw-semibold text-body-secondary">Teacher Code</label>
                                <input type="text" id="teacher_code" value="{{ $hasTeacher ? ($teacher_code ?? '') : '' }}" class="form-control js-teacher-info" disabled>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="full_name" class="form-label small fw-semibold text-body-secondary">Full Name</label>
                                <input type="text" id="full_name" value="{{ $hasTeacher ? ($full_name ?? '') : '' }}" class="form-control js-teacher-info" disabled>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="gender" class="form-label small fw-semibold text-body-secondary">Gender</label>
                                <input type="text" id="gender" value="{{ $hasTeacher ? (usergenderLabel($gender ?? '') ?? '') : '' }}" class="form-control js-teacher-info" disabled>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="phone" class="form-label small fw-semibold text-body-secondary">Phone</label>
                                <input type="text" id="phone" value="{{ $hasTeacher ? ($phone ?? '') : '' }}" class="form-control js-teacher-info" disabled>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="address" class="form-label small fw-semibold text-body-secondary">Address</label>
                                <input type="text" id="address" value="{{ $hasTeacher ? ($address ?? '') : '' }}" class="form-control js-teacher-info" disabled>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="email" class="form-label small fw-semibold text-body-secondary">Email</label>
                                <input type="text" id="email" value="{{ $hasTeacher ? ($email ?? '') : '' }}" class="form-control js-teacher-info" disabled>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
            {{-- Gửi form #classDeleteForm bằng AJAX sau khi xác nhận (classes/partials/delete-script) --}}
            <button type="button" class="btn btn-outline-danger me-auto js-delete-class" form="classDeleteForm"
                    @disabled($del_flg)
                    data-class-name="{{ $class_name }}">
                <i class="bi bi-trash3 me-1"></i>Delete
            </button>
            <a href="{{ route('classes', $listQuery) }}" class="btn btn-outline-secondary">
                <i class="bi bi-x-lg me-1"></i>Cancel
            </a>
            <button id="btnSaveClass" type="submit" class="btn btn-primary" @disabled($del_flg)>
                <i class="bi bi-floppy me-1"></i>Save
            </button>
        </div>
    </form>

    {{-- Form xóa tách riêng vì không được lồng form trong form edit --}}
    <form id="classDeleteForm" method="POST" action="{{ route('classes/delete') }}">
        @csrf
        <input type="hidden" name="id" value="{{ $id }}">
        @foreach ($listQuery as $queryName => $queryValue)
            <input type="hidden" name="{{ $queryName }}" value="{{ $queryValue }}">
        @endforeach
    </form>

    {{-- Nút Change Assignments mở màn hình teaching-assignments/edit theo class + học kỳ hiện tại --}}
    <form id="assignmentChangeForm" method="POST" action="{{ route('teaching-assignments/edit') }}">
        @csrf
        <input type="hidden" name="class_id" value="{{ $id }}">
        <input type="hidden" name="semester_id" value="{{ $currentSemesterId ?? '' }}">
    </form>

    {{-- Nút Detail ở danh sách học sinh submit form này (name="id" lấy từ nút được bấm) --}}
    <form id="studentDetailForm" method="POST" action="{{ route('students/edit') }}">
        @csrf
    </form>

    <div id="teacherPopup" class="teacher-popup d-none" role="dialog" aria-modal="true" aria-labelledby="teacherPopupTitle">
        <div class="teacher-popup-backdrop js-teacher-popup-close"></div>
        <div class="teacher-popup-dialog">
            <div class="teacher-popup-header">
                <h4 id="teacherPopupTitle" class="teacher-popup-title mb-0">Change Homeroom Teacher</h4>
                <button type="button" class="btn-close js-teacher-popup-close" aria-label="Close"></button>
            </div>
            <div class="teacher-popup-search">
                <span class="form-label small fw-semibold text-body-secondary d-block">Search Teacher</span>
                @include('components.common.select2', [
                    'id' => 'teacherSelect',
                    'url' => route('classes/teacher-options'),
                    'placeholder' => '-- Search by teacher name or code --',
                    'searchPlaceholder' => 'Enter teacher name or code',
                ])
            </div>
            <div id="teacherListWrapper" class="teacher-popup-body list-loading-wrapper">
                <div id="teacherListAlert" class="alert alert-danger m-3 d-none" role="alert"></div>
                <div id="teacherListContent" class="teacher-popup-list"></div>
                <div id="teacherListLoading" class="list-loading-overlay d-none">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="teacher-popup-footer">
                <button type="button" class="btn btn-outline-secondary js-teacher-popup-close">Cancel</button>
                <button id="btnSaveTeacher" type="button" class="btn btn-primary" disabled>
                    <i class="bi bi-floppy me-1"></i>Save
                </button>
            </div>
        </div>
    </div>

    @include('components.common.confirm-popup')
    @include('classes.partials.delete-script')
@endsection

{{-- Danh sách teacher được chèn bằng AJAX nên component pagination không tự nạp CSS/JS, phải nạp tại đây --}}
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pagination.css') }}">
@endpush

@push('scripts')
<script src="{{ asset('js/pagination.js') }}" defer></script>
<script>
    $(function () {
        const $form = $('#classEditForm');
        const $teacherId = $('#homeroomTeacherId');
        const $btnRemove = $('#btnRemoveTeacher');

        // Đóng/mở khu vực Assignments (mặc định mở)
        $('#btnToggleAssignments').on('click', function () {
            const $content = $('#assignmentContent');
            const willShow = $content.hasClass('d-none');
            $content.toggleClass('d-none', !willShow);
            $(this).attr('aria-expanded', willShow);
            $('#assignmentArrow').toggleClass('bi-chevron-down', willShow).toggleClass('bi-chevron-right', !willShow);
        });

        // Remove giáo viên chủ nhiệm: xóa thông tin trên màn hình, homeroom_teacher_id = NULL (lưu khi bấm Save)
        $btnRemove.on('click', function () {
            $teacherId.val('');
            $('.js-teacher-info').val('');
            $btnRemove.addClass('d-none');
        });

        // Đóng/mở khu vực Assignments History (mặc định đóng)
        $('#btnToggleHistoryAssignments').on('click', function () {
            const $content = $('#historyAssignmentContent');
            const willShow = $content.hasClass('d-none');
            $content.toggleClass('d-none', !willShow);
            $(this).attr('aria-expanded', willShow);
            $('#historyAssignmentArrow').toggleClass('bi-chevron-down', willShow).toggleClass('bi-chevron-right', !willShow);
        });

        // ================= Popup đổi giáo viên chủ nhiệm =================
        const $popup = $('#teacherPopup');
        const $select = $('#teacherSelect');
        const $wrapper = $('#teacherListWrapper');
        const $content = $('#teacherListContent');
        const $loading = $('#teacherListLoading');
        const $alert = $('#teacherListAlert');
        const $btnSaveTeacher = $('#btnSaveTeacher');
        const currentClassId = $form.find('input[name="id"]').val();

        // Teacher đang chọn trong popup (lấy từ data attribute của radio), null = chưa chọn
        let pickedTeacher = null;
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
                data: $.extend({}, listParams, {
                    selected_teacher_id: pickedTeacher ? pickedTeacher.id : $teacherId.val(),
                    current_class_id: currentClassId
                }),
                dataType: 'json',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                beforeSend: function () {
                    $alert.addClass('d-none').text('');
                    $loading.removeClass('d-none');
                },
                success: function (res) {
                    if (res.success) {
                        $content.html(res.html);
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

        function openPopup() {
            pickedTeacher = null;
            $btnSaveTeacher.prop('disabled', true);
            $popup.removeClass('d-none');
            $('body').addClass('teacher-popup-open');
            // Reset điều kiện search rồi load danh sách (clear select2 sẽ tự load lại)
            listParams = { keyword: '', teacher_id: '', per_page: listParams.per_page, page: 1 };
            if ($select.find('.js-select2-value').val()) {
                window.CommonSelect2.clear($select);
            } else {
                loadTeachers({});
            }
        }

        function closePopup() {
            if (listXhr) {
                listXhr.abort();
            }
            $popup.addClass('d-none');
            $('body').removeClass('teacher-popup-open');
        }

        $('#btnChangeTeacher').on('click', openPopup);
        $popup.on('click', '.js-teacher-popup-close', closePopup);
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && !$popup.hasClass('d-none')) {
                closePopup();
            }
        });

        // Select2: search theo teacher_code / full_name -> lọc danh sách
        $select.on('select2:search', function (e, keyword) {
            loadTeachers({ keyword: keyword, teacher_id: '', page: 1 });
        });
        $select.on('select2:select', function (e, item) {
            loadTeachers({ keyword: '', teacher_id: item.id, page: 1 });
        });
        $select.on('select2:clear', function () {
            loadTeachers({ keyword: '', teacher_id: '', page: 1 });
        });

        // Chọn giáo viên bằng radio (dòng bị xám bị disable nên không chọn được)
        $content.on('change', '.js-teacher-radio', function () {
            if (this.checked && !this.disabled) {
                pickedTeacher = $.extend({ id: this.value }, $(this).data());
                $btnSaveTeacher.prop('disabled', false);
            }
        });
        $content.on('click', '.js-teacher-row', function (e) {
            if (!$(e.target).is('.js-teacher-radio')) {
                $(this).find('.js-teacher-radio').prop('checked', true).trigger('change');
            }
        });

        // Phân trang danh sách teacher bằng AJAX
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

        // Save: đóng popup, fill thông tin teacher lên màn hình (lưu vào database khi bấm Save của form)
        $btnSaveTeacher.on('click', function () {
            if (!pickedTeacher) {
                return;
            }
            $teacherId.val(pickedTeacher.id);
            $('#teacher_code').val(pickedTeacher.teacherCode);
            $('#full_name').val(pickedTeacher.fullName);
            $('#gender').val(pickedTeacher.gender);
            $('#phone').val(pickedTeacher.phone);
            $('#address').val(pickedTeacher.address);
            $('#email').val(pickedTeacher.email);
            $btnRemove.removeClass('d-none');
            closePopup();
        });

        // Chặn submit lặp khi bấm Save nhiều lần
        $form.on('submit', function () {
            $('#btnSaveClass').prop('disabled', true);
        });
    });
</script>
@endpush
