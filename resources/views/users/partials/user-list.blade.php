{{-- Bảng danh sách users: dùng cho lần load đầu (index) và cho AJAX search (UserController@search) --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 dashboard-table">
        <thead>
            <tr>
                @include('components.common.sortable-th', ['paginator' => $users, 'field' => 'name', 'label' => 'Name', 'class' => 'table-col-name'])
                @include('components.common.sortable-th', ['paginator' => $users, 'field' => 'email', 'label' => 'Email'])
                @include('components.common.sortable-th', ['paginator' => $users, 'field' => 'role', 'label' => 'Role'])
                @include('components.common.sortable-th', ['paginator' => $users, 'field' => 'status', 'label' => 'Status'])
                @include('components.common.sortable-th', ['paginator' => $users, 'field' => 'teacher_code', 'label' => 'Teacher Code'])
                @include('components.common.sortable-th', ['paginator' => $users, 'field' => 'employment_date', 'label' => 'Employment Date'])
                <th scope="col" class="text-center">Edit</th>
                <th scope="col" class="text-center">Delete</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $user)
                <tr>
                    <td class="fw-semibold">{{ $user['name'] }}</td>
                    <td>{{ $user['email'] }}</td>
                    <td>{{ userRoleLabel($user['role']) }}</td>
                    <td>
                        @if ((int) $user['status'] === 0)
                            <span class="badge rounded-pill status-badge status-active">Active</span>
                        @else
                            <span class="badge rounded-pill status-badge status-closed">Inactive</span>
                        @endif
                    </td>
                    <td>{{ $user['teacher_code'] ?? '—' }}</td>
                    <td class="text-nowrap">
                        {{ formatDate($user['employment_date']) }}
                    </td>
                    <td class="text-center">
                        <form action="{{ route('users/edit') }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="id" value="{{ $user['id'] }}">
                            <button type="submit"
                                    class="btn btn-sm btn-outline-primary"
                                    title="Edit"
                                    aria-label="Edit {{ $user['name'] }}">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                        </form>
                    </td>
                    <td class="text-center">
                        {{-- Xóa: mở popup confirm (components/common/confirm-popup), đồng ý mới submit form --}}
                        <form action="{{ route('users/delete') }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="id" value="{{ $user['id'] }}">
                            {{-- Giữ per_page + sort khi quay lại danh sách (trang 1) sau khi xóa --}}
                            <input type="hidden" name="{{ config('pagination.per_page_param') }}" value="{{ $users->perPage() }}">
                            <input type="hidden" name="sort" value="{{ request('sort') }}">
                            <input type="hidden" name="direction" value="{{ request('direction') }}">
                            <button type="button"
                                    class="btn btn-sm btn-outline-danger js-confirm-popup"
                                    title="Delete"
                                    aria-label="Delete {{ $user['name'] }}"
                                    data-confirm-title="Delete User"
                                    data-confirm-message="Are you sure you want to delete user &quot;{{ $user['name'] }}&quot;?"
                                    data-confirm-text="Delete">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-body-secondary py-5">
                        <i class="bi bi-people fs-1 d-block mb-2"></i>
                        No users found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.common.pagination', [
    'paginator' => $users
])
