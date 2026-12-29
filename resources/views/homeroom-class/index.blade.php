@extends('layouts.admin')

@section('title', 'Homeroom Class')

@section('content')

    @if ($class === [])
        <div class="alert alert-info" role="alert">
            <i class="bi bi-info-circle me-2"></i>{{ __('custom.homeroom_class_not_assigned') }}
        </div>
    @else
        {{-- ===== Khu vực 1: thông tin class ===== --}}
        <section class="card panel-card mb-4">
            <div class="card-header panel-header">
                <h3 class="panel-title mb-0"><i class="bi bi-info-circle me-2"></i>Class Information</h3>
            </div>
            <div class="card-body px-4 py-3">
                <div class="row g-3">
                    <div class="col-12 col-md-6 col-xl-4">
                        <span class="small fw-semibold text-body-secondary">Class Code:</span>
                        <span>{{ $class['class_code'] ?? '—' }}</span>
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <span class="small fw-semibold text-body-secondary">Class Name:</span>
                        <span>{{ $class['class_name'] ?? '—' }}</span>
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <span class="small fw-semibold text-body-secondary">Level:</span>
                        <span>{{ \App\Enums\MClassGradeLevel::tryFrom((int) $class['grade_level'])?->label() ?? '—' }}</span>
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <span class="small fw-semibold text-body-secondary">School Year:</span>
                        <span>{{ $class['school_year'] ?? '—' }}</span>
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <span class="small fw-semibold text-body-secondary">Homeroom Teacher:</span>
                        <span>{{ $class['homeroom_teacher_name'] ?? '—' }}</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== Khu vực 2: chọn semester trong năm học của class ===== --}}
        <section class="card panel-card mb-4">
            <div class="card-header panel-header">
                <h3 class="panel-title mb-0"><i class="bi bi-calendar3 me-2"></i>Semester</h3>
            </div>
            <div class="card-body px-4 py-3">
                <div class="row g-3">
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="semester_id" class="form-label small fw-semibold text-body-secondary">Semester</label>
                        <select id="semester_id" name="semester_id" class="form-select">
                            @forelse ($semesters as $semester)
                                <option value="{{ $semester['id'] }}" @selected($semester['id'] === $selectedSemesterId)>
                                    {{ $semester['name'] }} ({{ $semester['school_year'] }})
                                </option>
                            @empty
                                <option value="">No semesters found</option>
                            @endforelse
                        </select>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== Khu vực 3: danh sách students của class ===== --}}
        <section class="card panel-card mb-4">
            <div class="card-header panel-header d-flex align-items-center justify-content-between gap-2">
                <h3 class="panel-title mb-0">
                    Students List
                    <span class="badge rounded-pill status-badge status-closed ms-1">{{ count($students) }}</span>
                </h3>
                <button type="button" id="btnExportScores" class="btn btn-sm btn-outline-success" @disabled($selectedSemesterId === null)>
                    <i class="bi bi-file-earmark-excel me-1"></i>Export
                </button>
            </div>
            <div class="table-responsive class-student-list">
                <table class="table table-hover align-middle mb-0 dashboard-table">
                    <thead>
                        <tr>
                            <th scope="col">Student Code</th>
                            <th scope="col">Full Name</th>
                            <th scope="col">Gender</th>
                            <th scope="col" class="text-center">Scores</th>
                            <th scope="col" class="text-center">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $student)
                            <tr>
                                <td class="fw-semibold">{{ $student['student_code'] }}</td>
                                <td>{{ $student['full_name'] }}</td>
                                <td>{{ \App\Enums\StudentGender::tryFrom((string) $student['gender'])?->label() ?? '—' }}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-primary js-score-detail"
                                            data-student-id="{{ $student['id'] }}"
                                            data-student-name="{{ $student['full_name'] }}"
                                            title="Scores" aria-label="Scores {{ $student['full_name'] }}">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-secondary js-student-detail"
                                                data-student-id="{{ $student['id'] }}"
                                            title="Detail" aria-label="Detail {{ $student['full_name'] }}">
                                        <i class="bi bi-person-lines-fill"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-body-secondary py-5">
                                    No students found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- ===== Phân công giảng dạy của class (học kỳ đang diễn ra) ===== --}}
        <section class="card panel-card mb-4">
            <div class="card-header panel-header d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none d-flex align-items-center gap-2 js-toggle-section"
                        data-target="#assignmentContent" aria-expanded="true" aria-controls="assignmentContent">
                    <i class="bi bi-chevron-down js-toggle-arrow"></i>
                    <h3 class="panel-title mb-0"><i class="bi bi-journal-text me-2"></i>Assignments</h3>
                </button>
                <span class="badge rounded-pill text-bg-secondary">{{ count($assignments) }}</span>
            </div>
            <div id="assignmentContent">
                @include('classes.partials.assignment-list', ['assignments' => $assignments])
            </div>
        </section>

        <section class="card panel-card mb-4">
            <div class="card-header panel-header d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none d-flex align-items-center gap-2 js-toggle-section"
                        data-target="#historyAssignmentContent" aria-expanded="false" aria-controls="historyAssignmentContent">
                    <i class="bi bi-chevron-right js-toggle-arrow"></i>
                    <h3 class="panel-title mb-0"><i class="bi bi-clock-history me-2"></i>Assignments History</h3>
                </button>
                <span class="badge rounded-pill text-bg-secondary">{{ count($historyAssignments) }}</span>
            </div>
            <div id="historyAssignmentContent" class="d-none">
                @include('classes.partials.assignment-list', ['assignments' => $historyAssignments])
            </div>
        </section>

        @include('student-scores.partials.score-popup', [
            'scoresUrl' => route('homeroom-class/scores'),
            'classId' => $class['id'],
        ])

        {{-- Popup Detail: thông tin student (không dùng Bootstrap JS) --}}
        <div id="studentInfoPopup" class="teacher-popup d-none" role="dialog" aria-modal="true" aria-labelledby="studentInfoPopupTitle">
            <div class="teacher-popup-backdrop js-student-info-close"></div>
            <div class="teacher-popup-dialog">
                <div class="teacher-popup-header">
                    <h4 id="studentInfoPopupTitle" class="teacher-popup-title mb-0">Student Information</h4>
                    <button type="button" class="btn-close js-student-info-close" aria-label="Close"></button>
                </div>
                <div id="studentInfoPopupContent" class="assignment-popup-body overflow-auto"></div>
                <div class="teacher-popup-footer">
                    <button type="button" class="btn btn-outline-secondary js-student-info-close">Close</button>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    $(function () {
        // Đóng/mở khu vực Assignments và Assignments History
        $('.js-toggle-section').on('click', function () {
            const $content = $($(this).data('target'));
            const willShow = $content.hasClass('d-none');
            $content.toggleClass('d-none', !willShow);
            $(this).attr('aria-expanded', willShow);
            $(this).find('.js-toggle-arrow').toggleClass('bi-chevron-down', willShow).toggleClass('bi-chevron-right', !willShow);
        });

        // Export: tải file Excel theo semester đang chọn, không reload trang
        $('#btnExportScores').on('click', function () {
            const $button = $(this);

            $.ajax({
                url: "{{ route('homeroom-class/export') }}",
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    semester_id: $('#semester_id').val()
                },
                xhrFields: { responseType: 'blob' },
                beforeSend: function () {
                    $button.prop('disabled', true);
                },
                success: function (blob, status, xhr) {
                    // Tên file lấy từ header Content-Disposition do server trả về
                    const match = /filename="?([^";]+)"?/.exec(xhr.getResponseHeader('Content-Disposition') || '');
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a');

                    link.href = url;
                    link.download = match ? match[1] : 'student-scores.xlsx';
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    URL.revokeObjectURL(url);
                },
                error: function (xhr) {
                    // Response lỗi cũng là blob nên chọn message theo HTTP status
                    let message = 'An error occurred while exporting the file. Please try again.';
                    if (xhr.status === 419) {
                        message = 'Your session has expired. Please refresh the page.';
                    } else if (xhr.status === 404) {
                        message = 'Data not found.';
                    }
                    window.MessagePopup.open({ title: 'Notice', message: message });
                },
                complete: function () {
                    $button.prop('disabled', false);
                }
            });
        });

        // ================= Popup thông tin student =================
        const $infoPopup = $('#studentInfoPopup');

        function closeInfoPopup() {
            $infoPopup.addClass('d-none');
            $('body').removeClass('teacher-popup-open');
        }

        // Detail: load thông tin bằng AJAX, có kết quả mới mở popup
        $('.js-student-detail').on('click', function () {
            const $button = $(this);

            $.ajax({
                url: "{{ route('student_information') }}",
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    student_id: $button.data('studentId')
                },
                dataType: 'json',
                beforeSend: function () {
                    $button.prop('disabled', true);
                },
                success: function (res) {
                    if (res.success) {
                        $('#studentInfoPopupContent').html(res.html);
                        $infoPopup.removeClass('d-none');
                        $('body').addClass('teacher-popup-open');
                    } else {
                        window.MessagePopup.open({ title: 'Notice', message: res.message || 'Student not found.' });
                    }
                },
                error: function (xhr) {
                    let message = 'An error occurred while loading the student. Please try again.';
                    if (xhr.status === 419) {
                        message = 'Your session has expired. Please refresh the page.';
                    } else if (xhr.responseJSON?.message) {
                        message = xhr.responseJSON.message;
                    }
                    window.MessagePopup.open({ title: 'Notice', message: message });
                },
                complete: function () {
                    $button.prop('disabled', false);
                }
            });
        });

        $infoPopup.on('click', '.js-student-info-close', closeInfoPopup);
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && !$infoPopup.hasClass('d-none') && $('#messagePopup').hasClass('d-none')) {
                closeInfoPopup();
            }
        });
    });
</script>
@endpush
