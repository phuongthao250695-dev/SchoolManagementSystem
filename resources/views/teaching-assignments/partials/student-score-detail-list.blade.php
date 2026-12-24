<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 dashboard-table">
        <thead>
            <tr>
                <th scope="col">Score Type</th>
                <th scope="col">Score</th>
                <th scope="col">Description</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($details as $detail)
                <tr>
                    <td>{{ __('custom.score_type.'.$detail['score_type']) }}</td>
                    <td class="fw-semibold">{{ rtrim(rtrim(number_format((float) $detail['score'], 2, '.', ''), '0'), '.') }}</td>
                    <td>{{ $detail['description'] ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
