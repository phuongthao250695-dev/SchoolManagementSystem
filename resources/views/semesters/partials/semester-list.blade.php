<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 dashboard-table">
        <thead>
            <tr>
                @include('components.common.sortable-th', ['paginator' => $semesters, 'field' => 'name', 'label' => 'Name', 'class' => 'table-col-name'])
                @include('components.common.sortable-th', ['paginator' => $semesters, 'field' => 'school_year', 'label' => 'School Year'])
                @include('components.common.sortable-th', ['paginator' => $semesters, 'field' => 'start_date', 'label' => 'Start Date'])
                @include('components.common.sortable-th', ['paginator' => $semesters, 'field' => 'end_date', 'label' => 'End Date'])
                <th scope="col">Status</th>
                <th scope="col" class="text-center">Edit</th>
                <th scope="col" class="text-center">Inactive</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($semesters as $semester)
                @php
                    $statusEnum = \App\Enums\SemesterStatus::tryFrom((int) $semester['status']);
                    $isActive = $statusEnum === \App\Enums\SemesterStatus::Active;
                @endphp
                <tr>
                    <td class="fw-semibold">{{ $semester['name'] }}</td>
                    <td>{{ $semester['school_year'] }}</td>
                    <td>{{ formatDate($semester['start_date']) }}</td>
                    <td>{{ formatDate($semester['end_date']) }}</td>
                    <td>
                        <span class="badge rounded-pill status-badge {{ $isActive ? 'status-active' : 'status-closed' }}">{{ $statusEnum?->label() ?? '—' }}</span>
                    </td>
                    <td class="text-center">
                        <form action="{{ route('semesters/edit') }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="id" value="{{ $semester['id'] }}">
                            {{-- Giữ per_page + sort khi quay lại danh sách --}}
                            <input type="hidden" name="{{ config('pagination.per_page_param') }}" value="{{ $semesters->perPage() }}">
                            <input type="hidden" name="sort" value="{{ request('sort') }}">
                            <input type="hidden" name="direction" value="{{ request('direction') }}">
                            <button type="submit" class="btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit {{ $semester['name'] }}">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                        </form>
                    </td>
                    <td class="text-center">
                        {{-- Chỉ semester đang Active mới có nút Inactive; đồng ý ở popup confirm mới submit form --}}
                        @if ($isActive)
                            <form action="{{ route('semesters/inactive') }}" method="POST" class="d-inline">
                                @csrf
                                <input type="hidden" name="id" value="{{ $semester['id'] }}">
                                <input type="hidden" name="{{ config('pagination.per_page_param') }}" value="{{ $semesters->perPage() }}">
                                <input type="hidden" name="sort" value="{{ request('sort') }}">
                                <input type="hidden" name="direction" value="{{ request('direction') }}">
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger js-confirm-popup"
                                        title="Inactive"
                                        aria-label="Inactive {{ $semester['name'] }}"
                                        data-confirm-title="Inactive Semester"
                                        data-confirm-message="Are you sure you want to inactive semester &quot;{{ $semester['name'] }}&quot;?"
                                        data-confirm-text="Inactive">
                                    <i class="bi bi-slash-circle"></i>
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-body-secondary py-5">
                        No semesters found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.common.pagination', [
    'paginator' => $semesters
])
