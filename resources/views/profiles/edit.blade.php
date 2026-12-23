@extends('layouts.admin')

@section('title', 'Profile')

@section('content')

    <form id="profileEditForm" method="POST" action="{{ route('profile/update') }}" novalidate>
        @csrf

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
                                <label for="role" class="form-label small fw-semibold text-body-secondary">Role</label>
                                <input type="text" id="role" value="{{ userRoleLabel($role ?? '') }}" class="form-control" disabled>
                            </div>
                            <div class="col-12">
                                <label for="password" class="form-label small fw-semibold text-body-secondary">Password</label>
                                <input type="text" id="password" name="password" value="{{ old('password') }}" autocomplete="off"
                                       class="form-control @error('password') is-invalid @enderror" placeholder="Leave blank to keep current password">
                                @error('password')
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
                                <input type="text" id="teacher_code" value="{{ $teacher_code ?? '' }}" class="form-control" disabled>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="employment_date" class="form-label small fw-semibold text-body-secondary">Employment Date</label>
                                <input type="text" id="employment_date" value="{{ formatDate($employment_date ?? null) }}" class="form-control" disabled>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="date_of_birth" class="form-label small fw-semibold text-body-secondary">Date of Birth</label>
                                <input type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth', $date_of_birth ?? '') }}"
                                       class="form-control @error('date_of_birth') is-invalid @enderror">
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
                        </div>
                    </div>
                </section>
            </div>
        </div>

        {{-- ===== Nút chức năng ===== --}}
        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
            <button id="btnSaveProfile" type="submit" class="btn btn-primary">
                <i class="bi bi-floppy me-1"></i>Save
            </button>
        </div>
    </form>
@endsection
