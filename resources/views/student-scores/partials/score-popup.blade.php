{{-- Dùng chung cho /student_scores và /homeroom-class. Tham số: $scoresUrl, $classId --}}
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
                url: "{{ $scoresUrl }}",
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    id: {{ (int) $classId }},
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
