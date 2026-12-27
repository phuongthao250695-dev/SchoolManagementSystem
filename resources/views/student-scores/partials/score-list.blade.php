<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 dashboard-table">
        <thead>
            <tr>
                <th scope="col">Subject ID</th>
                <th scope="col">Subject Name</th>
                <th scope="col">Regular</th>
                <th scope="col">Fifteen Minute</th>
                <th scope="col">Midterm</th>
                <th scope="col">Final</th>
                <th scope="col">Total Score</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($subjects as $subject)
                <tr>
                    <td>{{ $subject['subject_id'] }}</td>
                    <td class="fw-semibold">{{ $subject['subject_name'] }}</td>
                    <td>{{ $subject['regular'] ?? '—' }}</td>
                    <td>{{ $subject['fifteen_minute'] ?? '—' }}</td>
                    <td>{{ $subject['midterm'] ?? '—' }}</td>
                    <td>{{ $subject['final'] ?? '—' }}</td>
                    <td class="fw-semibold">{{ $subject['total_score'] ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-body-secondary py-5">No subjects found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
