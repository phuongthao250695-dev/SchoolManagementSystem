<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 dashboard-table">
        <thead>
            <tr>
                <th scope="col">No.</th>
                <th scope="col">Semester</th>
                @include('components.common.sortable-th', ['paginator' => $teachingAssignments, 'field' => 'school_year', 'label' => 'School Year'])
                @include('components.common.sortable-th', ['paginator' => $teachingAssignments, 'field' => 'class_code', 'label' => 'Class Code'])
                @include('components.common.sortable-th', ['paginator' => $teachingAssignments, 'field' => 'subject_name', 'label' => 'Subject Name'])
                @include('components.common.sortable-th', ['paginator' => $teachingAssignments, 'field' => 'subject_code', 'label' => 'Subject Code'])
                @include('components.common.sortable-th', ['paginator' => $teachingAssignments, 'field' => 'teacher_code', 'label' => 'Teacher Code'])
                @include('components.common.sortable-th', ['paginator' => $teachingAssignments, 'field' => 'user_name', 'label' => 'Teacher Name'])
                <th scope="col" class="text-center">Edit</th>
                <th scope="col" class="text-center">Delete</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($teachingAssignments as $teachingAssignment)
                <tr>
                    <td>{{ $teachingAssignments->firstItem() + $loop->index }}</td>
                    <td>{{ $teachingAssignment['semester_name'] ?? '—' }}</td>
                    <td>{{ $teachingAssignment['school_year'] ?? '—' }}</td>
                    <td class="fw-semibold">{{ $teachingAssignment['class_code'] ?? '—' }}</td>
                    <td>{{ $teachingAssignment['subject_name'] ?? '—' }}</td>
                    <td>{{ $teachingAssignment['subject_code'] ?? '—' }}</td>
                    <td>{{ $teachingAssignment['teacher_code'] ?? '—' }}</td>
                    <td>{{ $teachingAssignment['user_name'] ?? '—' }}</td>
                    <td class="text-center">
                        {{-- Chỉ hiển thị khi semesters.status = 0 và m_classes.status = 0 --}}
                        @if ((int) ($teachingAssignment['semester_status'] ?? 1) === 0 && (int) ($teachingAssignment['class_status'] ?? 1) === 0)
                            <form method="POST" action="{{ route('teaching-assignments/edit') }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="class_id" value="{{ $teachingAssignment['class_id'] }}">
                                <input type="hidden" name="semester_id" value="{{ $teachingAssignment['semester_id'] }}">
                                <button type="submit" class="btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit teaching assignment">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                            </form>
                        @endif
                    </td>
                    <td class="text-center">
                        {{-- Chưa xử lý --}}
                        <button type="button" class="btn btn-sm btn-outline-danger" title="Delete" aria-label="Delete teaching assignment">
                            <i class="bi bi-trash3"></i>
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center text-body-secondary py-5">
                        No teaching assignments found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.common.pagination', [
    'paginator' => $teachingAssignments
])
