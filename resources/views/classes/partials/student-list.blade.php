<div class="table-responsive class-student-list">
    <table class="table table-hover align-middle mb-0 dashboard-table">
        <thead>
            <tr>
                <th scope="col" class="table-col-name">Student Code</th>
                <th scope="col">Full Name</th>
                <th scope="col">Date of Birth</th>
                <th scope="col">Gender</th>
                <th scope="col">Address</th>
                <th scope="col" class="text-center">Detail</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($students as $student)
                <tr>
                    <td class="fw-semibold">{{ $student['student_code'] }}</td>
                    <td>{{ $student['full_name'] }}</td>
                    <td>{{ formatDate($student['date_of_birth']) }}</td>
                    <td>{{ \App\Enums\StudentGender::tryFrom((string) $student['gender'])?->label() ?? '—' }}</td>
                    <td>{{ $student['address'] ?? '—' }}</td>
                    <td class="text-center">
                        <button type="submit" form="studentDetailForm" name="id" value="{{ $student['id'] }}"
                                class="btn btn-sm btn-outline-primary"
                                title="Detail"
                                aria-label="Detail {{ $student['full_name'] }}">
                            <i class="bi bi-eye"></i>
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-body-secondary py-5">
                        No students found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
