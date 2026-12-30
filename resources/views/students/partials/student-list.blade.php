<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 dashboard-table">
        <thead>
            <tr>
                @include('components.common.sortable-th', ['paginator' => $students, 'field' => 'student_code', 'label' => 'Student Code', 'class' => 'table-col-student-code'])
                @include('components.common.sortable-th', ['paginator' => $students, 'field' => 'full_name', 'label' => 'Full Name', 'class' => 'table-col-student-name'])
                <th scope="col">Gender</th>
                @include('components.common.sortable-th', ['paginator' => $students, 'field' => 'address', 'label' => 'Address', 'class' => 'table-col-student-address'])
                @include('components.common.sortable-th', ['paginator' => $students, 'field' => 'class_name', 'label' => 'Class Name'])
                @include('components.common.sortable-th', ['paginator' => $students, 'field' => 'class_code', 'label' => 'Class Code'])
                @include('components.common.sortable-th', ['paginator' => $students, 'field' => 'school_year', 'label' => 'School Year'])
                <th scope="col">Status</th>
                <th scope="col" class="text-center">Edit</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($students as $student)
                <tr @class(['table-secondary' => (int) $student['status'] === \App\Enums\StudentStatus::Inactive->value])>
                    <td class="fw-semibold">{{ $student['student_code'] }}</td>
                    <td>{{ $student['full_name'] }}</td>
                    <td>{{ \App\Enums\StudentGender::tryFrom((string) $student['gender'])?->label() ?? '—' }}</td>
                    <td>{{ $student['address'] ?? '—' }}</td>
                    <td>{{ $student['class_name'] ?? '—' }}</td>
                    <td>{{ $student['class_code'] ?? '—' }}</td>
                    <td>{{ $student['school_year'] ?? '—' }}</td>
                    <td>{{ \App\Enums\StudentStatus::tryFrom((int) $student['status'])?->label() ?? '—' }}</td>
                    <td class="text-center">
                        <form action="{{ route('students/edit') }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="id" value="{{ $student['id'] }}">
                            {{-- Giữ per_page + sort khi quay lại danh sách --}}
                            <input type="hidden" name="{{ config('pagination.per_page_param') }}" value="{{ $students->perPage() }}">
                            <input type="hidden" name="sort" value="{{ request('sort') }}">
                            <input type="hidden" name="direction" value="{{ request('direction') }}">
                            <button type="submit"
                                    class="btn btn-sm btn-outline-primary"
                                    title="Edit"
                                    aria-label="Edit {{ $student['full_name'] }}">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center text-body-secondary py-5">
                        No students found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.common.pagination', [
    'paginator' => $students
])
