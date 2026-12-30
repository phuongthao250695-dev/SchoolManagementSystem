<?php

namespace App\Http\Requests\Students;

use App\Models\Student;
use App\Models\StudentStatusHistories;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateStudentStatusRequest extends FormRequest
{
    // Tách lỗi của popup khỏi lỗi của form edit, và để view biết cần mở lại popup
    protected $errorBag = 'studentStatus';

    /**
     * Quyền đã được kiểm tra ở route (middleware "role:admin").
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Type khác temporarily_absent thì bỏ qua ngày gửi lên
        $excludeDate = 'exclude_unless:type,'.StudentStatusHistories::TEMPORARILY_ABSENT;

        return [
            'student_id' => ['required', 'integer', Rule::exists(Student::class, 'id')],
            'type' => ['required', 'string', Rule::in(array_keys(__('custom.student_status_type')))],
            'start_date' => [$excludeDate, 'required', 'date'],
            'end_date' => [$excludeDate, 'required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Validate lỗi thì quay lại đúng màn hình edit (mở bằng POST), giữ per_page + sort.
     */
    protected function getRedirectUrl(): string
    {
        return route('students/edit', ['id' => $this->input('student_id')]
            + $this->only(config('pagination.per_page_param'), 'sort', 'direction'));
    }
}
