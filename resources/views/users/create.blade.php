@extends('layouts.admin')

@section('title', 'Create User')

@section('content')

    <form id="userCreateForm" method="POST" action="{{ route('users/store') }}" novalidate>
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
                                <input type="text" id="name" name="name" value="{{ old('name') }}"
                                       class="form-control @error('name') is-invalid @enderror" placeholder="Enter name">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="email" class="form-label small fw-semibold text-body-secondary">
                                    Email <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="email" name="email" value="{{ old('email') }}"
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
                                    <option value="">-- Select role --</option>
                                    @foreach (\App\Enums\UserRole::cases() as $role)
                                        <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>
                                    @endforeach
                                </select>
                                @error('role')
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
                                <label for="employment_date" class="form-label small fw-semibold text-body-secondary">Employment Date</label>
                                <input type="text" id="employment_date" name="employment_date" value="{{ old('employment_date') }}"
                                       class="form-control js-datepicker @error('employment_date') is-invalid @enderror">
                                @error('employment_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="date_of_birth" class="form-label small fw-semibold text-body-secondary">Date of Birth</label>
                                <input type="text" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth') }}"
                                       class="form-control js-datepicker @error('date_of_birth') is-invalid @enderror">
                                @error('date_of_birth')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="gender" class="form-label small fw-semibold text-body-secondary">Gender</label>
                                <select id="gender" name="gender" class="form-select @error('gender') is-invalid @enderror">
                                    <option value="">-- Select gender --</option>
                                    @foreach (\App\Enums\UserGender::cases() as $gender)
                                        <option value="{{ $gender->value }}" @selected(old('gender') === $gender->value)>{{ $gender->label() }}</option>
                                    @endforeach
                                </select>
                                @error('gender')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="phone" class="form-label small fw-semibold text-body-secondary">Phone</label>
                                <input type="text" id="phone" name="phone" value="{{ old('phone') }}" @digitsOnly(11)
                                       class="form-control @error('phone') is-invalid @enderror" placeholder="Enter phone number">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="address" class="form-label small fw-semibold text-body-secondary">Address</label>
                                <input type="text" id="address" name="address" value="{{ old('address') }}"
                                       class="form-control @error('address') is-invalid @enderror" placeholder="Enter address">
                                @error('address')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="subjects" class="form-label small fw-semibold text-body-secondary">Subjects</label>
                                @include('components.common.select2-multiple', [
                                    'id'          => 'subjectSelect',
                                    'name'        => 'subjects',
                                    'options'     => $subjectOptions ?? [],
                                    'selected'    => old('subjects', []),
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
                            <div class="col-12">
                                <label for="position" class="form-label small fw-semibold text-body-secondary">
                                    Position <span class="text-danger">*</span>
                                </label>
                                <select id="position" name="position" class="form-select @error('position') is-invalid @enderror">
                                    <option value="">-- Select position --</option>
                                    @foreach (__('custom.positions') as $key => $label)
                                        <option value="{{ $key }}" @selected(old('position') === (string) $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('position')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label small fw-semibold text-body-secondary">Description</label>
                                <textarea id="description" name="description" rows="3"
                                          class="form-control @error('description') is-invalid @enderror" placeholder="Enter description">{{ old('description') }}</textarea>
                                @error('description')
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
            <a href="{{ route('users') }}" class="btn btn-outline-secondary">
                <i class="bi bi-x-lg me-1"></i>Cancel
            </a>
            <button id="btnSaveUser" type="submit" class="btn btn-primary">
                <i class="bi bi-floppy me-1"></i>Save
            </button>
        </div>
    </form>
@endsection
