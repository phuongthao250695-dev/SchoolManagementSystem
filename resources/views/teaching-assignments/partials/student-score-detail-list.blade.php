<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 dashboard-table">
        <thead>
            <tr>
                <th scope="col">Score Type</th>
                <th scope="col">Score</th>
                <th scope="col">Description</th>
                @if ($canDelete)
                    <th scope="col" class="text-center">Delete</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($details as $detail)
                <tr>
                    <td>{{ __('custom.score_type.'.$detail['score_type']) }}</td>
                    <td class="fw-semibold">{{ rtrim(rtrim(number_format((float) $detail['score'], 2, '.', ''), '0'), '.') }}</td>
                    <td>{{ $detail['description'] ?? '—' }}</td>
                    @if ($canDelete)
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-danger js-score-detail-delete"
                                    data-id="{{ $detail['id'] }}"
                                    title="Delete" aria-label="Delete score">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
