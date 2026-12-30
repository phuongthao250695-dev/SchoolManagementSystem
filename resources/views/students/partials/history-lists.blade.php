<section class="card panel-card mt-4">
    <div class="card-header panel-header">
        <h3 class="panel-title mb-0"><i class="bi bi-clock-history me-2"></i>Class History</h3>
    </div>
    <div class="table-responsive student-history-list">
        <table class="table table-hover align-middle mb-0 dashboard-table">
            <thead>
                <tr>
                    <th scope="col">No.</th>
                    <th scope="col">Class ID</th>
                    <th scope="col">Class Name</th>
                    <th scope="col">Start Date</th>
                    <th scope="col">End Date</th>
                    <th scope="col">School Year</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($classHistories as $history)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $history['class_id'] }}</td>
                        <td>{{ $history['class_name'] ?? '—' }}</td>
                        <td>{{ formatDate($history['start_date']) }}</td>
                        <td>{{ formatDate($history['end_date']) }}</td>
                        <td>{{ $history['school_year'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-body-secondary py-4">No class history.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="card panel-card mt-4">
    <div class="card-header panel-header">
        <h3 class="panel-title mb-0"><i class="bi bi-journal-text me-2"></i>Status History</h3>
    </div>
    <div class="table-responsive student-history-list">
        <table class="table table-hover align-middle mb-0 dashboard-table">
            <thead>
                <tr>
                    <th scope="col">No.</th>
                    <th scope="col">Type</th>
                    <th scope="col">Start Date</th>
                    <th scope="col">End Date</th>
                    <th scope="col">Reason</th>
                    <th scope="col">Note</th>
                    <th scope="col">Approved By</th>
                    <th scope="col">Approved At</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($statusHistories as $history)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ __('custom.student_status_type')[$history['type']] ?? $history['type'] }}</td>
                        <td>{{ formatDate($history['start_date']) }}</td>
                        <td>{{ formatDate($history['end_date']) }}</td>
                        <td class="text-break">{{ $history['reason'] ?? '—' }}</td>
                        <td class="text-break">{{ $history['note'] ?? '—' }}</td>
                        <td>{{ $history['approved_by_name'] ?? '—' }}</td>
                        <td>{{ formatDate($history['approved_at']) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-body-secondary py-4">No status history.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
