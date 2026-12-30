{{-- Popup Add Student Status ở students/edit (không dùng Bootstrap JS). Lỗi validate thì tự mở lại --}}
@php
    $statusErrors = $errors->getBag('studentStatus');
    // Chỉ lấy lại giá trị đã nhập khi request trước là của popup này
    $isStatusOld = old('type') !== null;
@endphp

<div id="studentStatusPopup" class="teacher-popup student-status-popup {{ $statusErrors->any() || $isStatusOld ? '' : 'd-none' }}"
     role="dialog" aria-modal="true" aria-labelledby="studentStatusPopupTitle">
    <div class="teacher-popup-backdrop js-student-status-close"></div>
    <form id="studentStatusForm" class="teacher-popup-dialog assignment-popup-dialog" method="POST"
          action="{{ route('students/add-status') }}" data-student-name="{{ $full_name }}" novalidate>
        @csrf
        <input type="hidden" name="student_id" value="{{ $id }}">
        @foreach ($listQuery as $queryName => $queryValue)
            <input type="hidden" name="{{ $queryName }}" value="{{ $queryValue }}">
        @endforeach

        <div class="teacher-popup-header">
            <h4 id="studentStatusPopupTitle" class="teacher-popup-title mb-0">Add Student Status</h4>
            <button type="button" class="btn-close js-student-status-close" aria-label="Close"></button>
        </div>

        <div class="assignment-popup-body">
            <div class="row g-3">
                <div class="col-12">
                    <label for="status_student_id" class="form-label small fw-semibold text-body-secondary">Student ID</label>
                    <input type="text" id="status_student_id" value="{{ $id }}" class="form-control" disabled>
                </div>
                <div class="col-12">
                    <label for="status_type" class="form-label small fw-semibold text-body-secondary">
                        Type <span class="text-danger">*</span>
                    </label>
                    <select id="status_type" name="type" class="form-select {{ $statusErrors->has('type') ? 'is-invalid' : '' }}">
                        <option value="">-- Select type --</option>
                        @foreach (__('custom.student_status_type') as $typeValue => $typeLabel)
                            <option value="{{ $typeValue }}" @selected(old('type') === $typeValue)>{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                    @if ($statusErrors->has('type'))
                        <div class="invalid-feedback">{{ $statusErrors->first('type') }}</div>
                    @endif
                </div>
                @foreach (['start_date' => 'Start Date', 'end_date' => 'End Date'] as $dateField => $dateLabel)
                    <div class="col-12 col-sm-6 js-status-date {{ old('type') === \App\Models\StudentStatusHistories::TEMPORARILY_ABSENT ? '' : 'd-none' }}">
                        <label for="status_{{ $dateField }}" class="form-label small fw-semibold text-body-secondary">
                            {{ $dateLabel }} <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="status_{{ $dateField }}" name="{{ $dateField }}" value="{{ old($dateField) }}"
                               class="form-control js-datepicker {{ $statusErrors->has($dateField) ? 'is-invalid' : '' }}">
                        @if ($statusErrors->has($dateField))
                            <div class="invalid-feedback d-block">{{ $statusErrors->first($dateField) }}</div>
                        @endif
                    </div>
                @endforeach
                @foreach (['reason' => 'Reason', 'note' => 'Note'] as $textField => $textLabel)
                    <div class="col-12">
                        <label for="status_{{ $textField }}" class="form-label small fw-semibold text-body-secondary">{{ $textLabel }}</label>
                        <textarea id="status_{{ $textField }}" name="{{ $textField }}" rows="3" maxlength="1000"
                                  class="form-control {{ $statusErrors->has($textField) ? 'is-invalid' : '' }}">{{ old($textField) }}</textarea>
                        @if ($statusErrors->has($textField))
                            <div class="invalid-feedback">{{ $statusErrors->first($textField) }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="teacher-popup-footer">
            <button type="button" class="btn btn-outline-secondary js-student-status-close">Cancel</button>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i>Submit
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    $(function () {
        const $popup = $('#studentStatusPopup');
        const $form = $('#studentStatusForm');
        const $type = $('#status_type');

        function togglePopup(isOpen) {
            $popup.toggleClass('d-none', !isOpen);
            $('body').toggleClass('teacher-popup-open', isOpen);
        }

        // Popup được mở sẵn do lỗi validate
        if (!$popup.hasClass('d-none')) {
            togglePopup(true);
        }

        $('#btnAddStudentStatus').on('click', function () {
            togglePopup(true);
            $type.trigger('focus');
        });

        $popup.on('click', '.js-student-status-close', function () {
            togglePopup(false);
        });

        // Bắt ở capture phase: chạy trước popup.js, nên Esc khi đang confirm chỉ đóng popup confirm
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !$('body').hasClass('confirm-popup-open')) {
                togglePopup(false);
            }
        }, true);

        // Chỉ temporarily_absent mới nhập Start Date, End Date
        $type.on('change', function () {
            $form.find('.js-status-date').toggleClass('d-none', $type.val() !== @js(\App\Models\StudentStatusHistories::TEMPORARILY_ABSENT));
        });

        $form.on('submit', function (e) {
            e.preventDefault();

            const typeText = $type.val() ? $type.find('option:selected').text() : '';

            window.ConfirmPopup.open({
                title: 'Add Student Status',
                message: 'Add status ' + (typeText ? '"' + typeText + '" ' : '') + 'for student "' + $form.attr('data-student-name') + '"?',
                confirmText: 'Submit',
                // submit() gốc không kích hoạt lại handler này
                onConfirm: function () { $form[0].submit(); }
            });
        });
    });
</script>
@endpush
