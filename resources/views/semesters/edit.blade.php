@extends('layouts.admin')

@section('title', 'Edit Semester')

@section('content')

    <form id="semesterEditForm" method="POST" action="{{ route('semesters/update') }}" novalidate>
        @csrf
        <input type="hidden" name="id" value="{{ $id }}">
        {{-- per_page + sort của danh sách semesters, giữ lại khi quay về /semesters --}}
        @foreach ($listQuery as $queryName => $queryValue)
            <input type="hidden" name="{{ $queryName }}" value="{{ $queryValue }}">
        @endforeach

        <section class="card panel-card">
            <div class="card-header panel-header">
                <h3 class="panel-title mb-0"><i class="bi bi-calendar-range me-2"></i>Semester Information</h3>
            </div>
            <div class="card-body px-4 py-3">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="name" class="form-label small fw-semibold text-body-secondary">
                            Name <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="name" name="name" value="{{ old('name', $name) }}" maxlength="100"
                               class="form-control @error('name') is-invalid @enderror" placeholder="Enter name">
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="school_year" class="form-label small fw-semibold text-body-secondary">
                            School Year <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="school_year" name="school_year" value="{{ old('school_year', $school_year) }}" maxlength="20"
                               class="form-control @error('school_year') is-invalid @enderror" placeholder="Enter school year">
                        @error('school_year')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="start_date" class="form-label small fw-semibold text-body-secondary">
                            Start Date <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="start_date" name="start_date" value="{{ old('start_date', $start_date) }}"
                               class="form-control js-datepicker @error('start_date') is-invalid @enderror">
                        @error('start_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="end_date" class="form-label small fw-semibold text-body-secondary">
                            End Date <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="end_date" name="end_date" value="{{ old('end_date', $end_date) }}"
                               class="form-control js-datepicker @error('end_date') is-invalid @enderror">
                        @error('end_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </section>

        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
            <a href="{{ route('semesters', $listQuery) }}" class="btn btn-outline-secondary">
                <i class="bi bi-x-lg me-1"></i>Cancel
            </a>
            <button id="btnSaveSemester" type="submit" class="btn btn-primary">
                <i class="bi bi-floppy me-1"></i>Save
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    $(function () {
        // Chặn submit lặp khi bấm Save nhiều lần
        $('#semesterEditForm').on('submit', function () {
            $('#btnSaveSemester').prop('disabled', true);
        });
    });
</script>
@endpush
