@extends('layouts.admin')

@section('title', 'Student Scores')

@section('content')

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
    <section class="card panel-card">
        <div class="card-header panel-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h3 class="panel-title mb-0">
                Students List
                <span class="badge rounded-pill status-badge status-closed ms-1">{{ count($students) }}</span>
            </h3>
            <a href="{{ route('classes') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
        </div>
        <div class="table-responsive class-student-list">
            <table class="table table-hover align-middle mb-0 dashboard-table">
                <thead>
                    <tr>
                        <th scope="col">Student Code</th>
                        <th scope="col">Full Name</th>
                        <th scope="col">Gender</th>
                        <th scope="col" class="text-center">Scores</th>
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
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-body-secondary py-5">
                                No students found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Popup Scores: điểm theo môn của student trong semester đang chọn (không dùng Bootstrap JS) --}}
    <div id="scoreDetailPopup" class="teacher-popup d-none" role="dialog" aria-modal="true" aria-labelledby="scoreDetailPopupTitle">
        <div class="teacher-popup-backdrop js-score-detail-close"></div>
        <div class="teacher-popup-dialog assignment-popup-dialog score-popup-dialog">
            <div class="teacher-popup-header">
                <h4 id="scoreDetailPopupTitle" class="teacher-popup-title mb-0">Scores</h4>
                <button type="button" class="btn-close js-score-detail-close" aria-label="Close"></button>
            </div>
            <div id="scoreDetailPopupContent" class="class-student-list"></div>
            <div class="teacher-popup-footer">
                <button type="button" class="btn btn-outline-secondary js-score-detail-close">Close</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    $(function () {
        const $popup = $('#scoreDetailPopup');
        const $content = $('#scoreDetailPopupContent');

        function closePopup() {
            $popup.addClass('d-none');
            $('body').removeClass('teacher-popup-open');
        }

        // Scores: gửi semester đang chọn, có kết quả mới mở popup
        $('.js-score-detail').on('click', function () {
            const $button = $(this);
            const data = $button.data();
            const semesterId = $('#semester_id').val();

            if (!semesterId) {
                window.MessagePopup.open({ title: 'Notice', message: 'Please select a semester.' });
                return;
            }

            $.ajax({
                url: "{{ route('student_scores/scores') }}",
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    id: {{ (int) $class['id'] }},
                    student_id: data.studentId,
                    semester_id: semesterId
                },
                dataType: 'json',
                beforeSend: function () {
                    $button.prop('disabled', true);
                },
                success: function (res) {
                    if (res.success) {
                        $content.html(res.html);
                        $('#scoreDetailPopupTitle').text('Scores - ' + data.studentName);
                        $popup.removeClass('d-none');
                        $('body').addClass('teacher-popup-open');
                    } else {
                        window.MessagePopup.open({ title: 'Notice', message: res.message || 'No scores found.' });
                    }
                },
                error: function (xhr) {
                    let message = 'An error occurred while loading the scores. Please try again.';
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

        $popup.on('click', '.js-score-detail-close', closePopup);
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && !$popup.hasClass('d-none') && $('#messagePopup').hasClass('d-none')) {
                closePopup();
            }
        });
    });
</script>
@endpush
