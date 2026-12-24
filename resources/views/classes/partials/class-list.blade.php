<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 dashboard-table">
        <thead>
            <tr>
                @include('components.common.sortable-th', ['paginator' => $classes, 'field' => 'class_code', 'label' => 'Class Code', 'class' => 'table-col-name'])
                @include('components.common.sortable-th', ['paginator' => $classes, 'field' => 'class_name', 'label' => 'Class Name'])
                @include('components.common.sortable-th', ['paginator' => $classes, 'field' => 'grade_level', 'label' => 'Grade Level'])
                @include('components.common.sortable-th', ['paginator' => $classes, 'field' => 'school_year', 'label' => 'School Year'])
                @include('components.common.sortable-th', ['paginator' => $classes, 'field' => 'teacher_code', 'label' => 'Teacher Code'])
                @include('components.common.sortable-th', ['paginator' => $classes, 'field' => 'full_name', 'label' => 'Teacher Name'])
                <th scope="col" class="text-center">Scores</th>
                <th scope="col" class="text-center">Edit</th>
                <th scope="col" class="text-center">Delete</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($classes as $class)
                <tr @class(['row-deleted' => $class['del_flg']])>
                    <td class="fw-semibold">{{ $class['class_code'] }}</td>
                    <td>{{ $class['class_name'] }}</td>
                    <td>{{ $class['grade_level'] }}</td>
                    <td>{{ $class['school_year'] }}</td>
                    <td>{{ $class['teacher_code'] ?? '—' }}</td>
                    <td>{{ $class['full_name'] ?? '—' }}</td>
                    <td class="text-center">
                        {{-- Chỉ hiện khi class Active (m_classes.status = 0) --}}
                        @if ((int) $class['status'] === \App\Enums\MClassStatus::Active->value)
                            <form action="{{ route('student_scores') }}" method="POST" class="d-inline">
                                @csrf
                                <input type="hidden" name="id" value="{{ $class['id'] }}">
                                <button type="submit"
                                        class="btn btn-sm btn-outline-success"
                                        title="Scores"
                                        aria-label="Scores {{ $class['class_name'] }}">
                                    <i class="bi bi-journal-text"></i>
                                </button>
                            </form>
                        @endif
                    </td>
                    <td class="text-center">
                        <form action="{{ route('classes/edit') }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="id" value="{{ $class['id'] }}">
                            {{-- Giữ per_page + sort khi quay lại danh sách (trang 1) sau khi lưu --}}
                            <input type="hidden" name="{{ config('pagination.per_page_param') }}" value="{{ $classes->perPage() }}">
                            <input type="hidden" name="sort" value="{{ request('sort') }}">
                            <input type="hidden" name="direction" value="{{ request('direction') }}">
                            <button type="submit"
                                    class="btn btn-sm btn-outline-primary"
                                    title="Edit"
                                    aria-label="Edit {{ $class['class_name'] }}">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                        </form>
                    </td>
                    <td class="text-center">
                        {{-- Xóa: confirm rồi gửi AJAX (classes/partials/delete-script) --}}
                        <form action="{{ route('classes/delete') }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="id" value="{{ $class['id'] }}">
                            <input type="hidden" name="{{ config('pagination.per_page_param') }}" value="{{ $classes->perPage() }}">
                            <input type="hidden" name="sort" value="{{ request('sort') }}">
                            <input type="hidden" name="direction" value="{{ request('direction') }}">
                            <button type="button"
                                    class="btn btn-sm btn-outline-danger js-delete-class"
                                    title="Delete"
                                    aria-label="Delete {{ $class['class_name'] }}"
                                    @disabled($class['del_flg'])
                                    data-class-name="{{ $class['class_name'] }}">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center text-body-secondary py-5">
                        <!-- <i class="bi bi-people fs-1 d-block mb-2"></i> -->
                        No classes found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.common.pagination', [
    'paginator' => $classes
])
