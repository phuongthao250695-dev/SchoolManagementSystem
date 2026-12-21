<?php

namespace App\Http\Requests\Subjects;

use App\Models\Subject;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubjectRequest extends FormRequest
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
            'id' => ['required', 'integer', Rule::exists(Subject::class, 'id')],
            // Bỏ qua chính subject đang sửa
            'code' => ['required', 'string', 'max:20', Rule::unique(Subject::class, 'code')->ignore($this->input('id'))],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['code.unique' => __('custom.subject_code_exists')];
    }

    /**
     * Validate lỗi thì quay lại đúng màn hình edit (mở bằng POST), giữ per_page + sort.
     */
    protected function getRedirectUrl(): string
    {
        return route('subjects/edit', ['id' => $this->input('id')]
            + $this->only(config('pagination.per_page_param'), 'sort', 'direction'));
    }
}
