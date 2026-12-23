<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 dashboard-table">
        <thead>
            <tr>
                @include('components.common.sortable-th', ['paginator' => $subjects, 'field' => 'code', 'label' => 'Code', 'class' => 'table-col-name'])
                @include('components.common.sortable-th', ['paginator' => $subjects, 'field' => 'name', 'label' => 'Name'])
                @include('components.common.sortable-th', ['paginator' => $subjects, 'field' => 'description', 'label' => 'Description'])
                <th scope="col" class="text-center">Edit</th>
                {{-- Tạm ẩn chức năng Delete (route subjects/delete đã gỡ), bỏ @if (false) để hiện lại --}}
                @if (false)
                    <th scope="col" class="text-center">Delete</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($subjects as $subject)
                <tr>
                    <td class="fw-semibold">{{ $subject['code'] }}</td>
                    <td>{{ $subject['name'] }}</td>
                    <td class="text-break">{{ $subject['description'] ?? '—' }}</td>
                    <td class="text-center">
                        <form action="{{ route('subjects/edit') }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="id" value="{{ $subject['id'] }}">
                            {{-- Giữ per_page + sort khi quay lại danh sách --}}
                            <input type="hidden" name="{{ config('pagination.per_page_param') }}" value="{{ $subjects->perPage() }}">
                            <input type="hidden" name="sort" value="{{ request('sort') }}">
                            <input type="hidden" name="direction" value="{{ request('direction') }}">
                            <button type="submit" class="btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit {{ $subject['name'] }}">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                        </form>
                    </td>
                    @if (false)
                    <td class="text-center">
                        {{-- Xóa: mở popup confirm (components/common/confirm-popup), đồng ý mới submit form --}}
                        <form action="{{ route('subjects/delete') }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="id" value="{{ $subject['id'] }}">
                            <input type="hidden" name="{{ config('pagination.per_page_param') }}" value="{{ $subjects->perPage() }}">
                            <input type="hidden" name="sort" value="{{ request('sort') }}">
                            <input type="hidden" name="direction" value="{{ request('direction') }}">
                            <button type="button"
                                    class="btn btn-sm btn-outline-danger js-confirm-popup"
                                    title="Delete"
                                    aria-label="Delete {{ $subject['name'] }}"
                                    data-confirm-title="Delete Subject"
                                    data-confirm-message="Are you sure you want to delete subject &quot;{{ $subject['name'] }}&quot;?"
                                    data-confirm-text="Delete">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </form>
                    </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-body-secondary py-5">
                        No subjects found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.common.pagination', [
    'paginator' => $subjects
])
