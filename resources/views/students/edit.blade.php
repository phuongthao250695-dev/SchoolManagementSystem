@extends('layouts.admin')

@section('title', 'Edit Student')

@section('content')

    <form id="studentEditForm" method="POST" action="{{ route('students/update') }}" novalidate
          data-student-name="{{ $full_name }}"
          data-class-id="{{ $class_id }}"
          data-class-text="{{ $currentClass['text'] ?? '' }}">
        @csrf
        <input type="hidden" name="id" value="{{ $id }}">
        {{-- per_page + sort của danh sách students, giữ lại khi quay về /students --}}
        @foreach ($listQuery as $queryName => $queryValue)
            <input type="hidden" name="{{ $queryName }}" value="{{ $queryValue }}">
        @endforeach

        {{-- Student đã xóa: fieldset disabled khóa toàn bộ input, select, select2 --}}
        <fieldset @disabled($del_flg)>
        <section class="card panel-card">
            <div class="card-header panel-header">
                <h3 class="panel-title mb-0"><i class="bi bi-person-vcard me-2"></i>Student Information</h3>
            </div>
            <div class="card-body px-4 py-3">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="student_code" class="form-label small fw-semibold text-body-secondary">Student Code</label>
                        <input type="text" id="student_code" value="{{ $student_code }}" class="form-control" disabled>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="full_name" class="form-label small fw-semibold text-body-secondary">
                            Full Name <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $full_name) }}" maxlength="255"
                               class="form-control @error('full_name') is-invalid @enderror" placeholder="Enter full name">
                        @error('full_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="date_of_birth" class="form-label small fw-semibold text-body-secondary">
                            Date of Birth
                        </label>
                        <input type="text" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth', $date_of_birth) }}"
                               class="form-control js-datepicker @error('date_of_birth') is-invalid @enderror">
                        @error('date_of_birth')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="gender" class="form-label small fw-semibold text-body-secondary">Gender</label>
                        <select id="gender" name="gender" class="form-select @error('gender') is-invalid @enderror">
                            <option value="">-- Select gender --</option>
                            @foreach (\App\Enums\StudentGender::cases() as $genderEnum)
                                <option value="{{ $genderEnum->value }}" @selected(old('gender', $gender) === $genderEnum->value)>{{ $genderEnum->label() }}</option>
                            @endforeach
                        </select>
                        @error('gender')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="address" class="form-label small fw-semibold text-body-secondary">
                            Address
                        </label>
                        <input type="text" id="address" name="address" value="{{ old('address', $address) }}" maxlength="255"
                               class="form-control @error('address') is-invalid @enderror" placeholder="Enter address">
                        @error('address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="parent_name" class="form-label small fw-semibold text-body-secondary">
                            Parent Name
                        </label>
                        <input type="text" id="parent_name" name="parent_name" value="{{ old('parent_name', $parent_name) }}" maxlength="255"
                               class="form-control @error('parent_name') is-invalid @enderror" placeholder="Enter parent name">
                        @error('parent_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="parent_phone" class="form-label small fw-semibold text-body-secondary">
                            Parent Phone
                        </label>
                        <input type="text" id="parent_phone" name="parent_phone" value="{{ old('parent_phone', $parent_phone) }}" @digitsOnly(11)
                               class="form-control @error('parent_phone') is-invalid @enderror" placeholder="Enter parent phone">
                        @error('parent_phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="parent_email" class="form-label small fw-semibold text-body-secondary">
                            Parent Email
                        </label>
                        <input type="text" id="parent_email" name="parent_email" value="{{ old('parent_email', $parent_email) }}" maxlength="255"
                               class="form-control @error('parent_email') is-invalid @enderror" placeholder="example@domain.com">
                        @error('parent_email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <span class="form-label small fw-semibold text-body-secondary d-block">
                            Class <span class="text-danger">*</span>
                        </span>
                        @include('components.common.select2', [
                            'id' => 'classSelect',
                            'name' => 'class_id',
                            'url' => route('students/class-options'),
                            'value' => $selectedClass['id'] ?? '',
                            'text' => $selectedClass['text'] ?? '',
                            'placeholder' => '-- Select class --',
                            'searchPlaceholder' => 'Enter class name or code',
                            'invalid' => $errors->has('class_id'),
                        ])
                        @error('class_id')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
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
        </fieldset>

        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
            {{-- Submit form #studentDeleteForm sau khi xác nhận trên popup --}}
            <button type="button" class="btn btn-outline-danger me-auto js-confirm-popup" form="studentDeleteForm"
                    @disabled($del_flg)
                    data-confirm-title="Delete Student"
                    data-confirm-message="Are you sure you want to delete student &quot;{{ $full_name }}&quot;?"
                    data-confirm-text="Delete">
                <i class="bi bi-trash3 me-1"></i>Delete
            </button>
            {{-- Chỉ hiện khi student đã xóa và còn trong thời hạn khôi phục --}}
            @if ($canRestore)
                <button type="button" class="btn btn-outline-success js-confirm-popup" form="studentRestoreForm"
                        data-confirm-title="Restore Student"
                        data-confirm-message="Are you sure you want to restore student &quot;{{ $full_name }}&quot;?"
                        data-confirm-text="Restore">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Restore
                </button>
            @endif
            <a href="{{ route('students', $listQuery) }}" class="btn btn-outline-secondary">
                <i class="bi bi-x-lg me-1"></i>Cancel
            </a>
            <button id="btnSaveStudent" type="submit" class="btn btn-primary" @disabled($del_flg)>
                <i class="bi bi-floppy me-1"></i>Save
            </button>
        </div>
    </form>

    {{-- Form xóa tách riêng vì không được lồng form trong form edit --}}
    <form id="studentDeleteForm" method="POST" action="{{ route('students/delete') }}">
        @csrf
        <input type="hidden" name="id" value="{{ $id }}">
        @foreach ($listQuery as $queryName => $queryValue)
            <input type="hidden" name="{{ $queryName }}" value="{{ $queryValue }}">
        @endforeach
    </form>

    @if ($canRestore)
        <form id="studentRestoreForm" method="POST" action="{{ route('students/restore') }}">
            @csrf
            <input type="hidden" name="id" value="{{ $id }}">
            @foreach ($listQuery as $queryName => $queryValue)
                <input type="hidden" name="{{ $queryName }}" value="{{ $queryValue }}">
            @endforeach
        </form>
    @endif

    @include('components.common.confirm-popup')
@endsection

@push('scripts')
<script>
    $(function () {
        const $form = $('#studentEditForm');
        const $btnSave = $('#btnSaveStudent');

        $form.on('submit', function (e) {
            const classId = $form.find('input[name="class_id"]').val();

            // Đổi class -> hỏi xác nhận trước khi gửi
            if (classId && classId !== String($form.data('classId'))) {
                e.preventDefault();

                const from = $form.attr('data-class-text') || 'none';
                const to = $('#classSelect .js-select2-text').text();

                window.ConfirmPopup.open({
                    title: 'Change Class',
                    message: 'Move student "' + $form.attr('data-student-name') + '" from class ' + from + ' to ' + to + '? The student code will be regenerated.',
                    confirmText: 'Change Class',
                    onConfirm: function () {
                        $btnSave.prop('disabled', true);
                        // submit() gốc không kích hoạt lại handler này
                        $form[0].submit();
                    }
                });
                return;
            }

            // Chặn submit lặp khi bấm Save nhiều lần
            $btnSave.prop('disabled', true);
        });
    });
</script>
@endpush
