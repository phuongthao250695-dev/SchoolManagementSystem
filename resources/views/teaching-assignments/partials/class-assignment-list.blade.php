<div class="table-responsive class-assignment-list">
    <table class="table table-hover align-middle mb-0 dashboard-table">
        <thead>
            <tr>
                <th scope="col">Subject Code</th>
                <th scope="col">Subject Name</th>
                <th scope="col">Teacher</th>
                <th scope="col">Semester</th>
                <th scope="col">School Year</th>
                <th scope="col" class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($assignments as $assignment)
                <tr>
                    <td class="fw-semibold">{{ $assignment['subject_code'] ?? '—' }}</td>
                    <td>{{ $assignment['subject_name'] ?? '—' }}</td>
                    <td>{{ $assignment['user_name'] ?? '—' }}</td>
                    <td>{{ $assignment['semester_name'] ?? '—' }}</td>
                    <td>{{ $assignment['school_year'] ?? '—' }}</td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-primary js-edit-assignment"
                                data-id="{{ $assignment['id'] }}"
                                data-subject-id="{{ $assignment['subject_id'] }}"
                                data-subject-text="{{ $assignment['subject_name'] }}"
                                data-teacher-id="{{ $assignment['teacher_id'] }}"
                                data-teacher-text="{{ $assignment['user_name'] }}">
                            <i class="bi bi-pencil-square me-1"></i>Edit
                        </button>
                        {{-- Chưa xử lý --}}
                        <button type="button" class="btn btn-sm btn-outline-danger js-delete-assignment" data-id="{{ $assignment['id'] }}">
                            <i class="bi bi-trash3 me-1"></i>Delete
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-body-secondary py-5">
                        No assignments found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
