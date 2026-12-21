@extends('layouts.admin')

@section('title', 'Edit Subject')

@section('content')

    <form id="subjectEditForm" method="POST" action="{{ route('subjects/update') }}" novalidate>
        @csrf
        <input type="hidden" name="id" value="{{ $id }}">
        {{-- per_page + sort của danh sách subjects, giữ lại khi quay về /subjects --}}
        @foreach ($listQuery as $queryName => $queryValue)
            <input type="hidden" name="{{ $queryName }}" value="{{ $queryValue }}">
        @endforeach

        <section class="card panel-card">
            <div class="card-header panel-header">
                <h3 class="panel-title mb-0"><i class="bi bi-book me-2"></i>Subject Information</h3>
            </div>
            <div class="card-body px-4 py-3">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="code" class="form-label small fw-semibold text-body-secondary">
                            Code <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="code" name="code" value="{{ old('code', $code) }}" maxlength="20"
                               class="form-control @error('code') is-invalid @enderror" placeholder="Enter code">
                        @error('code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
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
                    <div class="col-12">
                        <label for="description" class="form-label small fw-semibold text-body-secondary">Description</label>
                        <textarea id="description" name="description" rows="4"
                                  class="form-control @error('description') is-invalid @enderror" placeholder="Enter description">{{ old('description', $description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </section>

        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
            <a href="{{ route('subjects', $listQuery) }}" class="btn btn-outline-secondary">
                <i class="bi bi-x-lg me-1"></i>Cancel
            </a>
            <button id="btnSaveSubject" type="submit" class="btn btn-primary">
                <i class="bi bi-floppy me-1"></i>Save
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    $(function () {
        // Chặn submit lặp khi bấm Save nhiều lần
        $('#subjectEditForm').on('submit', function () {
            $('#btnSaveSubject').prop('disabled', true);
        });
    });
</script>
@endpush
