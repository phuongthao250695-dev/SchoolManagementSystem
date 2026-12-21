<?php

namespace App\Http\Requests\Semesters;

use App\Models\Semester;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSemesterRequest extends FormRequest
{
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
        return [
            'id' => ['required', 'integer', Rule::exists(Semester::class, 'id')],
            'name' => ['required', 'string', 'max:100'],
            'school_year' => ['required', 'string', 'max:20'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['end_date.after_or_equal' => __('custom.semester_date_range')];
    }

    /**
     * Validate lỗi thì quay lại đúng màn hình edit (mở bằng POST), giữ per_page + sort.
     */
    protected function getRedirectUrl(): string
    {
        return route('semesters/edit', ['id' => $this->input('id')]
            + $this->only(config('pagination.per_page_param'), 'sort', 'direction'));
    }
}
