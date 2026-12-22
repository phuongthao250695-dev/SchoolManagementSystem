<div class="table-responsive class-assignment-list">
    <table class="table table-hover align-middle mb-0 dashboard-table">
        <thead>
            <tr>
                <th scope="col">Subject Code</th>
                <th scope="col">Subject Name</th>
                <th scope="col">Teacher</th>
                <th scope="col">Semester</th>
                <th scope="col">School Year</th>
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
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-body-secondary py-5">
                        No assignments found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
