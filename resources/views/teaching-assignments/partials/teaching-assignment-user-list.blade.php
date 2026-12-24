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
                <th scope="col" class="text-center">Enter Scores</th>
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
                    <td class="text-center">
                        <form method="POST" action="{{ route('teaching-assignments-user/classes/details') }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="id" value="{{ $teachingAssignment['id'] }}">
                            @if ((int) ($teachingAssignment['semester_status'] ?? 1) === 0 && (int) ($teachingAssignment['class_status'] ?? 1) === 0)
                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil-square me-1"></i>Enter Scores
                                </button>
                            @else
                                <button type="submit" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-eye me-1"></i>Detail
                                </button>
                            @endif
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-body-secondary py-5">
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
