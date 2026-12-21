<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 dashboard-table">
        <thead>
            <tr>
                @include('components.common.sortable-th', ['paginator' => $students, 'field' => 'student_code', 'label' => 'Student Code', 'class' => 'table-col-name'])
                @include('components.common.sortable-th', ['paginator' => $students, 'field' => 'full_name', 'label' => 'Full Name'])
                <th scope="col">Gender</th>
                @include('components.common.sortable-th', ['paginator' => $students, 'field' => 'address', 'label' => 'Address'])
                @include('components.common.sortable-th', ['paginator' => $students, 'field' => 'class_name', 'label' => 'Class Name'])
                @include('components.common.sortable-th', ['paginator' => $students, 'field' => 'class_code', 'label' => 'Class Code'])
                @include('components.common.sortable-th', ['paginator' => $students, 'field' => 'school_year', 'label' => 'School Year'])
                <th scope="col" class="text-center">Edit</th>
                <th scope="col" class="text-center">Delete</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($students as $student)
                <tr @class(['table-secondary' => $student['del_flg']])>
                    <td class="fw-semibold">{{ $student['student_code'] }}</td>
                    <td>{{ $student['full_name'] }}</td>
                    <td>{{ \App\Enums\StudentGender::tryFrom((string) $student['gender'])?->label() ?? '—' }}</td>
                    <td>{{ $student['address'] ?? '—' }}</td>
                    <td>{{ $student['class_name'] ?? '—' }}</td>
                    <td>{{ $student['class_code'] ?? '—' }}</td>
                    <td>{{ $student['school_year'] ?? '—' }}</td>
                    {{-- Edit / Delete chưa xử lý --}}
                    <td class="text-center">
                        <button type="button"
                                class="btn btn-sm btn-outline-primary"
                                title="Edit"
                                aria-label="Edit {{ $student['full_name'] }}">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                    </td>
                    <td class="text-center">
                        <button type="button"
                                class="btn btn-sm btn-outline-danger"
                                title="Delete"
                                @disabled($student['del_flg'])
                                aria-label="Delete {{ $student['full_name'] }}">
                            <i class="bi bi-trash3"></i>
                        </button>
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
