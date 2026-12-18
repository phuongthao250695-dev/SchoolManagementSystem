{{--
    Danh sách teacher để chọn giáo viên chủ nhiệm (classes/create). Không sort.
    Teacher đã chủ nhiệm 1 class (class_id khác NULL) -> disable cả dòng, không chọn được.
    classes/edit truyền thêm currentClassId: teacher đang chủ nhiệm chính class này thì không bị disable.
--}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 dashboard-table">
        <thead>
            <tr>
                <th scope="col" class="text-center">Select</th>
                <th scope="col">ID</th>
                <th scope="col">Teacher Code</th>
                <th scope="col">Teacher Name</th>
                <th scope="col">Homeroom Class</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($teachers as $teacher)
                @php
                    $isAssigned = $teacher['class_id'] !== null && (string) $teacher['class_id'] !== (string) ($currentClassId ?? '');
                @endphp
                <tr class="{{ $isAssigned ? 'table-light text-body-secondary' : 'js-teacher-row' }}">
                    <td class="text-center">
                        <input type="radio" class="form-check-input js-teacher-radio" name="teacher_radio"
                               id="teacher_radio_{{ $teacher['id'] }}"
                               value="{{ $teacher['id'] }}"
                               data-label="{{ $teacher['teacher_code'] }} - {{ $teacher['full_name'] }}"
                               data-teacher-code="{{ $teacher['teacher_code'] }}"
                               data-full-name="{{ $teacher['full_name'] }}"
                               data-gender="{{ usergenderLabel($teacher['gender'] ?? '') }}"
                               data-phone="{{ $teacher['phone'] ?? '' }}"
                               data-address="{{ $teacher['address'] ?? '' }}"
                               data-email="{{ $teacher['email'] ?? '' }}"
                               aria-label="Select {{ $teacher['full_name'] }}"
                               @checked(! $isAssigned && (string) ($selectedTeacherId ?? '') === (string) $teacher['id'])
                               @disabled($isAssigned)>
                    </td>
                    <td>{{ $teacher['id'] }}</td>
                    <td class="fw-semibold">{{ $teacher['teacher_code'] }}</td>
                    <td>{{ $teacher['full_name'] }}</td>
                    <td>{{ $teacher['class_name'] ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-body-secondary py-5">
                        No teachers found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.common.pagination', [
    'paginator' => $teachers
])
