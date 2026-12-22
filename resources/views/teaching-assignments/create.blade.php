@extends('layouts.admin')

@section('title', 'Create Teaching Assignment')

@section('content')

    <form id="teachingAssignmentCreateForm" method="POST" action="{{ route('teaching-assignments/store') }}" novalidate>
        @csrf
        {{-- per_page + sort của danh sách teaching assignments, giữ lại khi quay về danh sách --}}
        @foreach ($listQuery as $queryName => $queryValue)
            <input type="hidden" name="{{ $queryName }}" value="{{ $queryValue }}">
        @endforeach

        <section class="card panel-card">
            <div class="card-header panel-header">
                <h3 class="panel-title mb-0"><i class="bi bi-journal-check me-2"></i>Teaching Assignment Information</h3>
            </div>
            <div class="card-body px-4 py-3">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="grade_level" class="form-label small fw-semibold text-body-secondary">
                            Level <span class="text-danger">*</span>
                        </label>
                        {{-- Chỉ dùng để lọc class, không lưu vào database --}}
                        <select id="grade_level" name="grade_level" class="form-select">
                            <option value="">-- Select level --</option>
                            @foreach (\App\Enums\MClassGradeLevel::cases() as $level)
                                <option value="{{ $level->value }}" @selected((string) old('grade_level') === (string) $level->value)>{{ $level->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <span class="form-label small fw-semibold text-body-secondary d-block">
                            Class <span class="text-danger">*</span>
                        </span>
                        @include('components.common.select2', [
                            'id' => 'classSelect',
                            'name' => 'class_id',
                            'url' => route('teaching-assignments/create-class-options'),
                            'extraSource' => '#grade_level',
                            'value' => $selectedClass['id'] ?? '',
                            'text' => $selectedClass['text'] ?? '',
                            'placeholder' => '-- Select class --',
                            'searchPlaceholder' => 'Enter class name or code',
                            'invalid' => $errors->has('class_id'),
                        ])
                        @error('class_id')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Note: Please select a class of the current school year.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <span class="form-label small fw-semibold text-body-secondary d-block">
                            Teacher <span class="text-danger">*</span>
                        </span>
                        @include('components.common.select2', [
                            'id' => 'teacherSelect',
                            'name' => 'teacher_id',
                            'url' => route('teaching-assignments/teacher-options'),
                            'value' => $selectedTeacher['id'] ?? '',
                            'text' => $selectedTeacher['text'] ?? '',
                            'placeholder' => '-- Select teacher --',
                            'searchPlaceholder' => 'Enter teacher name or code',
                            'invalid' => $errors->has('teacher_id'),
                        ])
                        @error('teacher_id')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <span class="form-label small fw-semibold text-body-secondary d-block">
                            Subject <span class="text-danger">*</span>
                        </span>
                        @include('components.common.select2', [
                            'id' => 'subjectSelect',
                            'name' => 'subject_id',
                            'url' => route('teaching-assignments/subject-options'),
                            'value' => $selectedSubject['id'] ?? '',
                            'text' => $selectedSubject['text'] ?? '',
                            'placeholder' => '-- Select subject --',
                            'searchPlaceholder' => 'Enter subject name or code',
                            'invalid' => $errors->has('subject_id'),
                        ])
                        @error('subject_id')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="semester_text" class="form-label small fw-semibold text-body-secondary">
                            Semester <span class="text-danger">*</span>
                        </label>
                        {{-- Semester đang diễn ra, không cho sửa: input disabled không được submit nên gửi qua hidden --}}
                        <input type="hidden" name="semester_id" value="{{ $currentSemester['id'] ?? '' }}">
                        <input type="text" id="semester_text" value="{{ $currentSemester['text'] ?? '' }}" disabled
                               class="form-control @error('semester_id') is-invalid @enderror"
                               placeholder="No semester is in progress">
                        @error('semester_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </section>

        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
            <a href="{{ route('teaching-assignments', $listQuery) }}" class="btn btn-outline-secondary">
                <i class="bi bi-x-lg me-1"></i>Cancel
            </a>
            <button id="btnSaveTeachingAssignment" type="submit" class="btn btn-primary">
                <i class="bi bi-floppy me-1"></i>Save
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    $(function () {
        // Đổi level -> xóa class đã chọn và load lại option class theo level mới
        $('#grade_level').on('change', function () {
            window.CommonSelect2.clear('#classSelect');
            window.CommonSelect2.refresh('#classSelect');
        });

        // Chặn submit lặp khi bấm Save nhiều lần
        $('#teachingAssignmentCreateForm').on('submit', function () {
            $('#btnSaveTeachingAssignment').prop('disabled', true);
        });
    });
</script>
@endpush
