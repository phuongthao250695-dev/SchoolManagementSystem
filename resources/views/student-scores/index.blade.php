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

    @include('student-scores.partials.score-popup', [
        'scoresUrl' => route('student_scores/scores'),
        'classId' => $class['id'],
    ])
@endsection
