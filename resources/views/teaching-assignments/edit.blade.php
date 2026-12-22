@extends('layouts.admin')

@section('title', 'Edit Class Assignments')

@section('content')

    <div class="row g-4">
        {{-- ===== Khu vực 1: thông tin class (chỉ xem) ===== --}}
        <div class="col-12">
            <section class="card panel-card">
                <div class="card-header panel-header">
                    <h3 class="panel-title mb-0"><i class="bi bi-easel me-2"></i>Class Information</h3>
                </div>
                <div class="card-body px-4 py-3">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <span class="form-label small fw-semibold text-body-secondary d-block">Class Code</span>
                            <span>{{ $class['class_code'] }}</span>
                        </div>
                        <div class="col-12 col-md-4">
                            <span class="form-label small fw-semibold text-body-secondary d-block">Class Name</span>
                            <span>{{ $class['class_name'] }}</span>
                        </div>
                        <div class="col-12 col-md-4">
                            <span class="form-label small fw-semibold text-body-secondary d-block">Grade Level</span>
                            <span>{{ \App\Enums\MClassGradeLevel::tryFrom((int) $class['grade_level'])?->label() ?? '—' }}</span>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- ===== Khu vực 2: danh sách phân công giảng dạy của class trong học kỳ ===== --}}
        <div class="col-12">
            <section id="assignmentSection" class="card panel-card"
                     data-class-id="{{ $class['id'] }}" data-semester-id="{{ $semester['id'] }}">
                <div class="card-header panel-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h3 class="panel-title mb-0"><i class="bi bi-journal-text me-2"></i>Assignments</h3>
                        <span id="assignmentCount" class="badge rounded-pill text-bg-secondary">{{ count($assignments) }}</span>
                        <span class="text-body-secondary small">{{ $semester['text'] }}</span>
                    </div>
                    <button id="btnAddAssignment" type="button" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>Add Assignment
                    </button>
                </div>
                <div id="assignmentListContent">
                    @include('teaching-assignments.partials.class-assignment-list', ['assignments' => $assignments])
                </div>
            </section>
        </div>
    </div>

    <div class="d-flex justify-content-end mt-4">
        {{-- classes/edit nhận id qua GET (hoặc POST) --}}
        <a href="{{ route('classes/edit', ['id' => $class['id']]) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>

    {{-- Popup Add / Edit assignment (không dùng Bootstrap JS) --}}
    <div id="assignmentPopup" class="teacher-popup d-none" role="dialog" aria-modal="true" aria-labelledby="assignmentPopupTitle">
        <div class="teacher-popup-backdrop js-assignment-popup-close"></div>
        <div class="teacher-popup-dialog assignment-popup-dialog">
            <div class="teacher-popup-header">
                <h4 id="assignmentPopupTitle" class="teacher-popup-title mb-0">Add Assignment</h4>
                <button type="button" class="btn-close js-assignment-popup-close" aria-label="Close"></button>
            </div>
            <div class="assignment-popup-body">
                <div id="assignmentPopupAlert" class="alert alert-danger d-none" role="alert"></div>
                {{-- subject_id đang chọn, dùng làm tham số của select2 teacher --}}
                <input type="hidden" id="assignmentSubjectId" name="subject_id" value="">
                <input type="hidden" id="assignmentId" value="">

                <div class="mb-3">
                    <span class="form-label small fw-semibold text-body-secondary d-block">
                        Subject <span class="text-danger">*</span>
                    </span>
                    <div id="assignmentSubjectBox">
                        @include('components.common.select2', [
                            'id' => 'assignmentSubjectSelect',
                            'url' => route('teaching-assignments/subject-options'),
                            'placeholder' => '-- Select subject --',
                            'searchPlaceholder' => 'Enter subject name or code',
                        ])
                    </div>
                    {{-- Edit: không cho đổi môn học --}}
                    <input type="text" id="assignmentSubjectText" class="form-control d-none" disabled>
                </div>
                <div class="mb-1">
                    <span class="form-label small fw-semibold text-body-secondary d-block">
                        Teacher <span class="text-danger">*</span>
                    </span>
                    @include('components.common.select2', [
                        'id' => 'assignmentTeacherSelect',
                        'url' => route('teaching-assignments/teacher-options-by-subject'),
                        'extraSource' => '#assignmentSubjectId',
                        'placeholder' => '-- Select teacher --',
                        'searchPlaceholder' => 'Enter teacher name or code',
                    ])
                </div>
            </div>
            <div class="teacher-popup-footer">
                <button type="button" class="btn btn-outline-secondary js-assignment-popup-close">Cancel</button>
                <button id="btnSaveAssignment" type="button" class="btn btn-primary">
                    <i class="bi bi-floppy me-1"></i><span id="btnSaveAssignmentText">Add</span>
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    $(function () {
        const $section = $('#assignmentSection');
        const classId = $section.data('classId');
        const semesterId = $section.data('semesterId');
        const $popup = $('#assignmentPopup');
        const $alert = $('#assignmentPopupAlert');
        const $subjectSelect = $('#assignmentSubjectSelect');
        const $teacherSelect = $('#assignmentTeacherSelect');
        const $subjectId = $('#assignmentSubjectId');
        const $assignmentId = $('#assignmentId');
        const $btnSave = $('#btnSaveAssignment');

        // 'add' hoặc 'edit'
        let mode = 'add';

        // Gán giá trị + text cho select2 (không bắn event)
        function setSelect2($select, id, text) {
            $select.find('.js-select2-value').val(id);
            $select.find('.js-select2-text').text(text).removeClass('select2-placeholder');
            $select.find('.js-select2-clear').removeClass('d-none');
        }

        // Xóa teacher đang chọn và bắt load lại option (vì subject đã đổi)
        function resetTeacher() {
            $teacherSelect.find('.js-select2-search').val('');
            window.CommonSelect2.clear($teacherSelect);
            window.CommonSelect2.refresh($teacherSelect);
        }

        function openPopup(newMode, data) {
            mode = newMode;
            $alert.addClass('d-none').text('');
            $subjectSelect.find('.js-select2-search').val('');

            if (mode === 'add') {
                $('#assignmentPopupTitle').text('Add Assignment');
                $('#btnSaveAssignmentText').text('Add');
                $('#assignmentSubjectBox').removeClass('d-none');
                $('#assignmentSubjectText').addClass('d-none').val('');
                $assignmentId.val('');
                window.CommonSelect2.clear($subjectSelect);
                window.CommonSelect2.refresh($subjectSelect);
                $subjectId.val('');
                resetTeacher();
            } else {
                $('#assignmentPopupTitle').text('Edit Assignment');
                $('#btnSaveAssignmentText').text('Save');
                $('#assignmentSubjectBox').addClass('d-none');
                $('#assignmentSubjectText').removeClass('d-none').val(data.subjectText);
                $assignmentId.val(data.id);
                $subjectId.val(data.subjectId);
                $teacherSelect.find('.js-select2-search').val('');
                window.CommonSelect2.refresh($teacherSelect);
                setSelect2($teacherSelect, data.teacherId, data.teacherText);
            }

            $btnSave.prop('disabled', false);
            $popup.removeClass('d-none');
            $('body').addClass('teacher-popup-open');
        }

        function closePopup() {
            $popup.addClass('d-none');
            $('body').removeClass('teacher-popup-open');
        }

        $('#btnAddAssignment').on('click', function () {
            openPopup('add');
        });
        $section.on('click', '.js-edit-assignment', function () {
            openPopup('edit', $(this).data());
        });
        $popup.on('click', '.js-assignment-popup-close', closePopup);
        $(document).on('keydown', function (e) {
            // Popup thông báo (message popup) đang mở thì Esc chỉ đóng popup thông báo
            if (e.key === 'Escape' && !$popup.hasClass('d-none') && $('#messagePopup').hasClass('d-none')) {
                closePopup();
            }
        });

        // Đổi subject -> xóa teacher đã chọn, teacher chỉ gồm giáo viên dạy subject mới
        $subjectSelect.on('select2:select', function (e, item) {
            $subjectId.val(item.id);
            resetTeacher();
        });
        $subjectSelect.on('select2:clear', function () {
            $subjectId.val('');
            resetTeacher();
        });

        // Add / Save: gửi AJAX, thành công thì cập nhật lại danh sách
        $btnSave.on('click', function () {
            const teacherId = $teacherSelect.find('.js-select2-value').val();
            let url;
            let data = { class_id: classId, semester_id: semesterId, teacher_id: teacherId };

            if (mode === 'add') {
                url = "{{ route('teaching-assignments/store-by-class') }}";
                data.subject_id = $subjectId.val();

                if (!data.subject_id) {
                    $alert.text('Please select a subject.').removeClass('d-none');
                    return;
                }
            } else {
                url = "{{ route('teaching-assignments/update-by-class') }}";
                data.id = $assignmentId.val();
            }

            if (!teacherId) {
                $alert.text('Please select a teacher.').removeClass('d-none');
                return;
            }

            $.ajax({
                url: url,
                type: 'POST',
                data: data,
                dataType: 'json',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                beforeSend: function () {
                    $alert.addClass('d-none').text('');
                    $btnSave.prop('disabled', true);
                },
                success: function (res) {
                    if (res.success) {
                        $('#assignmentListContent').html(res.html);
                        $('#assignmentCount').text(res.total);
                        closePopup();
                    } else {
                        window.MessagePopup.open({ title: 'Notice', message: res.message || 'Unable to save the assignment.' });
                    }
                },
                error: function (xhr) {
                    let message = 'An error occurred while saving. Please try again.';
                    if (xhr.status === 422 && xhr.responseJSON?.errors) {
                        message = Object.values(xhr.responseJSON.errors).flat().join(' ');
                    } else if (xhr.status === 419) {
                        message = 'Your session has expired. Please refresh the page.';
                    } else if (xhr.responseJSON?.message) {
                        message = xhr.responseJSON.message;
                    }
                    // Môn học trùng, giáo viên không hợp lệ... -> hiện popup thông báo
                    window.MessagePopup.open({ title: 'Notice', message: message });
                },
                complete: function () {
                    $btnSave.prop('disabled', false);
                }
            });
        });
    });
</script>
@endpush
