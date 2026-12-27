@extends('layouts.admin')

@section('title', 'Enter Scores')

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

    {{-- ===== Khu vực 2: danh sách students của class ===== --}}
    <section class="card panel-card">
        <div class="card-header panel-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h3 class="panel-title mb-0">
                Students List
                <span class="badge rounded-pill status-badge status-closed ms-1">{{ count($students) }}</span>
            </h3>
            <a href="{{ route('teaching-assignments-user') }}" class="btn btn-outline-secondary btn-sm">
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
                        <th scope="col" class="text-center">Total Score</th>
                        <th scope="col" class="text-center">Scores Detail</th>
                        @if ($canEnterScores)
                            <th scope="col" class="text-center">Enter Scores</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr>
                            <td class="fw-semibold">{{ $student['student_code'] }}</td>
                            <td>{{ $student['full_name'] }}</td>
                            <td>{{ \App\Enums\StudentGender::tryFrom((string) $student['gender'])?->label() ?? '—' }}</td>
                            <td class="text-center fw-semibold">{{ $student['total_score'] === null ? '—' : rtrim(rtrim(number_format((float) $student['total_score'], 2, '.', ''), '0'), '.') }}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-primary js-score-detail"
                                        data-student-score-id="{{ $student['student_score_id'] }}"
                                        data-student-name="{{ $student['full_name'] }}"
                                        @disabled($student['student_score_id'] === null)
                                        title="Scores Detail" aria-label="Scores detail {{ $student['full_name'] }}">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </td>
                            @if ($canEnterScores)
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-primary js-enter-score"
                                            data-student-id="{{ $student['id'] }}"
                                            data-student-score-id="{{ $student['student_score_id'] }}"
                                            data-student-name="{{ $student['full_name'] }}"
                                            title="Enter Scores" aria-label="Enter scores {{ $student['full_name'] }}">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canEnterScores ? 6 : 5 }}" class="text-center text-body-secondary py-5">
                                No students found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    {{-- Popup Scores Detail (không dùng Bootstrap JS) --}}
    <div id="scoreDetailPopup" class="teacher-popup d-none" role="dialog" aria-modal="true" aria-labelledby="scoreDetailPopupTitle">
        <div class="teacher-popup-backdrop js-score-detail-close"></div>
        <div class="teacher-popup-dialog score-popup-dialog">
            <div class="teacher-popup-header">
                <h4 id="scoreDetailPopupTitle" class="teacher-popup-title mb-0">Scores Detail</h4>
                <button type="button" class="btn-close js-score-detail-close" aria-label="Close"></button>
            </div>
            <div id="scoreDetailPopupContent" class="class-student-list"></div>
            <div class="teacher-popup-footer">
                <button type="button" class="btn btn-outline-secondary js-score-detail-close">Close</button>
            </div>
        </div>
    </div>

    @if ($canEnterScores)
        {{-- Popup confirm xóa điểm --}}
        @include('components.common.confirm-popup')

        {{-- Popup Enter Scores (không dùng Bootstrap JS) --}}
        <div id="scorePopup" class="teacher-popup d-none" role="dialog" aria-modal="true" aria-labelledby="scorePopupTitle">
            <div class="teacher-popup-backdrop js-score-popup-close"></div>
            <div class="teacher-popup-dialog assignment-popup-dialog">
                <form id="scoreForm" novalidate>
                    @csrf
                    <input type="hidden" name="teaching_assignment_id" value="{{ $teachingAssignmentId }}">
                    <input type="hidden" name="student_id" id="scoreStudentId">
                    <input type="hidden" name="student_score_id" id="scoreStudentScoreId">
                    <div class="teacher-popup-header">
                        <h4 id="scorePopupTitle" class="teacher-popup-title mb-0">Enter Scores</h4>
                        <button type="button" class="btn-close js-score-popup-close" aria-label="Close"></button>
                    </div>
                    <div class="assignment-popup-body">
                        <div id="scorePopupAlert" class="alert alert-danger d-none" role="alert"></div>
                        <div class="mb-3">
                            <label for="score_type" class="form-label small fw-semibold text-body-secondary">Score Type <span class="text-danger">*</span></label>
                            <select id="score_type" name="score_type" class="form-select">
                                <option value="">-- Select score type --</option>
                                @foreach (__('custom.score_type') as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="score" class="form-label small fw-semibold text-body-secondary">Score <span class="text-danger">*</span></label>
                            <input type="text" id="score" name="score" class="form-control" placeholder="0 - 10" @floatOnly(2)>
                        </div>
                        <div>
                            <label for="description" class="form-label small fw-semibold text-body-secondary">Description</label>
                            <textarea id="description" name="description" rows="3" maxlength="255" class="form-control"></textarea>
                        </div>
                    </div>
                    <div class="teacher-popup-footer">
                        <button type="button" class="btn btn-outline-secondary js-score-popup-close">Close</button>
                        <button type="submit" id="btnSaveScore" class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@if ($canEnterScores)
@push('scripts')
<script>
    $(function () {
        const $popup = $('#scorePopup');
        const $form = $('#scoreForm');
        const $alert = $('#scorePopupAlert');
        const $save = $('#btnSaveScore');

        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
        });

        function closePopup() {
            $popup.addClass('d-none');
            $('body').removeClass('teacher-popup-open');
        }

        // Mở popup cho student được chọn, xóa dữ liệu nhập lần trước
        $('.js-enter-score').on('click', function () {
            const data = $(this).data();
            $form[0].reset();
            $alert.addClass('d-none').text('');
            $('#scoreStudentId').val(data.studentId);
            $('#scoreStudentScoreId').val(data.studentScoreId || '');
            $('#scorePopupTitle').text('Enter Scores - ' + data.studentName);
            $popup.removeClass('d-none');
            $('body').addClass('teacher-popup-open');
        });

        $popup.on('click', '.js-score-popup-close', closePopup);
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && !$popup.hasClass('d-none')) {
                closePopup();
            }
        });

        // Save: AJAX, thành công thì load lại trang details (flash status do server đặt)
        $form.on('submit', function (e) {
            e.preventDefault();
            $.ajax({
                url: "{{ route('teaching-assignments-user/classes/details/store') }}",
                type: 'POST',
                data: new FormData($form[0]),
                dataType: 'json',
                processData: false,
                contentType: false,
                beforeSend: function () {
                    $alert.addClass('d-none').text('');
                    $save.prop('disabled', true);
                },
                success: function (res) {
                    if (res.success) {
                        window.location.href = res.url;
                        return;
                    }
                    $alert.text(res.message || 'Unable to save the score.').removeClass('d-none');
                    $save.prop('disabled', false);
                },
                error: function (xhr) {
                    let message = 'An error occurred while saving the score. Please try again.';
                    if (xhr.status === 422 && xhr.responseJSON?.errors) {
                        message = Object.values(xhr.responseJSON.errors).flat().join(' ');
                    } else if (xhr.status === 419) {
                        message = 'Your session has expired. Please refresh the page.';
                    } else if (xhr.responseJSON?.message) {
                        message = xhr.responseJSON.message;
                    }
                    $alert.text(message).removeClass('d-none');
                    $save.prop('disabled', false);
                }
            });
        });
    });
</script>
@endpush
@endif

@push('scripts')
<script>
    $(function () {
        const $detailPopup = $('#scoreDetailPopup');
        const $detailContent = $('#scoreDetailPopupContent');

        function closeDetailPopup() {
            $detailPopup.addClass('d-none');
            $('body').removeClass('teacher-popup-open');
        }

        // Detail: gọi AJAX lấy điểm chi tiết, có dữ liệu mới mở popup
        $('.js-score-detail').on('click', function () {
            const $button = $(this);
            const data = $button.data();

            // Student chưa có điểm (student_score_id = NULL) thì không mở popup
            if (!data.studentScoreId) {
                return;
            }

            $.ajax({
                url: "{{ route('teaching-assignments-user/classes/details/scores') }}",
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    teaching_assignment_id: {{ $teachingAssignmentId }},
                    student_score_id: data.studentScoreId
                },
                dataType: 'json',
                beforeSend: function () {
                    $button.prop('disabled', true);
                },
                success: function (res) {
                    if (res.success) {
                        $detailContent.html(res.html);
                        $('#scoreDetailPopupTitle').text('Scores Detail - ' + data.studentName);
                        $detailPopup.removeClass('d-none');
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

        // Delete: confirm -> AJAX POST, thành công thì load lại trang details (flash status do server đặt)
        $detailPopup.on('click', '.js-score-detail-delete', function () {
            const $button = $(this);

            window.ConfirmPopup.open({
                title: 'Delete Score',
                message: 'Are you sure you want to delete this score?',
                confirmText: 'Delete',
                onConfirm: function () {
                    $button.prop('disabled', true);

                    $.ajax({
                        url: "{{ route('student_score_details/delete') }}",
                        type: 'POST',
                        data: {
                            _token: $('meta[name="csrf-token"]').attr('content'),
                            teaching_assignment_id: {{ $teachingAssignmentId }},
                            id: $button.data('id')
                        },
                        dataType: 'json',
                        success: function (res) {
                            if (res.success) {
                                window.location.href = res.url;
                                return;
                            }
                            $button.prop('disabled', false);
                            window.MessagePopup.open({ title: 'Notice', message: res.message || 'Unable to delete the score.' });
                        },
                        error: function (xhr) {
                            let message = 'An error occurred while deleting the score. Please try again.';
                            if (xhr.status === 419) {
                                message = 'Your session has expired. Please refresh the page.';
                            } else if (xhr.responseJSON?.message) {
                                message = xhr.responseJSON.message;
                            }
                            $button.prop('disabled', false);
                            window.MessagePopup.open({ title: 'Notice', message: message });
                        }
                    });
                }
            });
        });

        $detailPopup.on('click', '.js-score-detail-close', closeDetailPopup);
        // Capture: chạy trước handler Esc của popup confirm, để Esc không đóng luôn cả popup Detail
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !$detailPopup.hasClass('d-none')
                && $('#messagePopup').hasClass('d-none')
                && !$('body').hasClass('confirm-popup-open')) {
                closeDetailPopup();
            }
        }, true);
    });
</script>
@endpush
