@extends('layouts.admin')

@section('title', 'Edit User')

@section('content')

    <form id="userEditForm" method="POST" action="{{ route('users/update') }}" novalidate>
        @csrf
        <input type="hidden" name="id" value="{{ old('id', $id ?? '') }}">

        <div class="row g-4">
            {{-- ===== Thông tin tài khoản ===== --}}
            <div class="col-12 col-xl-5">
                <section class="card panel-card h-100">
                    <div class="card-header panel-header">
                        <h3 class="panel-title mb-0"><i class="bi bi-person-circle me-2"></i>Account Information</h3>
                    </div>
                    <div class="card-body px-4 py-3">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="name" class="form-label small fw-semibold text-body-secondary">
                                    Name <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="name" name="name" value="{{ old('name', $name ?? '') }}"
                                       class="form-control @error('name') is-invalid @enderror" placeholder="Enter name">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="email" class="form-label small fw-semibold text-body-secondary">
                                    Email <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="email" name="email" value="{{ old('email', $email ?? '') }}"
                                       class="form-control @error('email') is-invalid @enderror" placeholder="example@domain.com">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="role" class="form-label small fw-semibold text-body-secondary">
                                    Role <span class="text-danger">*</span>
                                </label>
                                <select id="role" name="role" class="form-select @error('role') is-invalid @enderror">
                                    @foreach (\App\Enums\UserRole::cases() as $roleEnum)
                                        <option value="{{ $roleEnum->value }}" @selected(old('role', $role ?? '') === $roleEnum->value)>{{ $roleEnum->label() }}</option>
                                    @endforeach
                                </select>
                                @error('role')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="status" class="form-label small fw-semibold text-body-secondary">
                                    Status <span class="text-danger">*</span>
                                </label>
                                <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                                    @foreach (\App\Enums\UserStatus::cases() as $statusEnum)
                                        <option value="{{ $statusEnum->value }}"
                                            @selected((string) old('status', $status ?? '') === (string) $statusEnum->value)>
                                            {{ $statusEnum->label() }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ===== Thông tin giáo viên ===== --}}
            <div class="col-12 col-xl-7">
                <section class="card panel-card h-100">
                    <div class="card-header panel-header">
                        <h3 class="panel-title mb-0"><i class="bi bi-person-badge me-2"></i>Teacher Information</h3>
                    </div>
                    <div class="card-body px-4 py-3">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="teacher_code" class="form-label small fw-semibold text-body-secondary">Teacher Code</label>
                                <input type="text" id="teacher_code" name="teacher_code" value="{{ old('teacher_code', $teacher_code ?? '') }}"
                                       class="form-control @error('teacher_code') is-invalid @enderror" placeholder="Enter teacher code" disabled>
                                @error('teacher_code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="employment_date" class="form-label small fw-semibold text-body-secondary">Employment Date</label>
                                <input type="text" id="employment_date" name="employment_date" value="{{ old('employment_date', $employment_date ?? '') }}"
                                       class="form-control js-datepicker @error('employment_date') is-invalid @enderror">
                                @error('employment_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="date_of_birth" class="form-label small fw-semibold text-body-secondary">Date of Birth</label>
                                <input type="text" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth', $date_of_birth ?? '') }}"
                                       class="form-control js-datepicker @error('date_of_birth') is-invalid @enderror">
                                @error('date_of_birth')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="gender" class="form-label small fw-semibold text-body-secondary">Gender</label>
                                <select id="gender" name="gender" class="form-select @error('gender') is-invalid @enderror">
                                    <option value="">-- Select gender --</option>
                                    @foreach (\App\Enums\UserGender::cases() as $genderEnum)
                                        <option value="{{ $genderEnum->value }}" @selected(old('gender', $gender ?? '') === $genderEnum->value)>{{ $genderEnum->label() }}</option>
                                    @endforeach
                                </select>
                                @error('gender')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="phone" class="form-label small fw-semibold text-body-secondary">Phone</label>
                                <input type="text" id="phone" name="phone" value="{{ old('phone', $phone ?? '') }}" @digitsOnly(11)
                                       class="form-control @error('phone') is-invalid @enderror" placeholder="Enter phone number">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="address" class="form-label small fw-semibold text-body-secondary">Address</label>
                                <input type="text" id="address" name="address" value="{{ old('address', $address ?? '') }}"
                                       class="form-control @error('address') is-invalid @enderror" placeholder="Enter address">
                                @error('address')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="teacher_status" class="form-label small fw-semibold text-body-secondary">Teacher Status</label>
                                <select id="teacher_status" name="teacher_status" class="form-select @error('teacher_status') is-invalid @enderror">
                                    @foreach (\App\Enums\TeacherStatus::cases() as $teacherStatusEnum)
                                        <option value="{{ $teacherStatusEnum->value }}"
                                            @selected((string) old('teacher_status', $teacher_status ?? '') === (string) $teacherStatusEnum->value)>
                                            {{ $teacherStatusEnum->label() }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('teacher_status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="resignation_date"class="form-label small fw-semibold text-body-secondary">Resignation Date</label>
                                <input type="text" id="resignation_date" name="resignation_date" value="{{ old('resignation_date', $resignation_date ?? '') }}"
                                       class="form-control js-datepicker @error('resignation_date') is-invalid @enderror">
                                @error('resignation_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="subjects" class="form-label small fw-semibold text-body-secondary">Subjects</label>
                                @include('components.common.select2-multiple', [
                                    'id'          => 'subjectSelect',
                                    'name'        => 'subjects',
                                    'options'     => $subjectOptions ?? [],
                                    'selected'    => old('subjects', $selectedSubjects ?? []),
                                    'placeholder' => '-- Select subjects --',
                                    'invalid'     => $errors->has('subjects') || $errors->has('subjects.*'),
                                ])
                                @error('subjects')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                @error('subjects.*')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        {{-- ===== Nút chức năng ===== --}}
        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
            {{-- Submit form #userInactiveForm sau khi xác nhận trên popup --}}
            <button type="button" class="btn btn-outline-danger me-auto js-confirm-popup" form="userInactiveForm"
                    data-confirm-title="{{ __('custom.user_inactive_confirm_title') }}"
                    data-confirm-message="{{ __('custom.user_inactive_confirm_message') }}"
                    data-confirm-text="Inactive">
                <i class="bi bi-person-x me-1"></i>Inactive User
            </button>
            <a href="{{ route('users') }}" class="btn btn-outline-secondary">
                <i class="bi bi-x-lg me-1"></i>Cancel
            </a>
            <button id="btnSaveUser" type="submit" class="btn btn-primary">
                <i class="bi bi-floppy me-1"></i>Save
            </button>
        </div>
    </form>

    {{-- Form inactive tách riêng vì không được lồng form trong form edit --}}
    <form id="userInactiveForm" method="POST" action="{{ route('users/inactive') }}">
        @csrf
        <input type="hidden" name="id" value="{{ $id ?? '' }}">
    </form>

    @include('components.common.confirm-popup')
@endsection
