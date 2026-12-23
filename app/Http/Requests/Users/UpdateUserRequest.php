<?php

namespace App\Http\Requests\Users;

use App\Enums\TeacherStatus;
use App\Enums\UserGender;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
            'id' => ['required', 'integer', Rule::exists(User::class, 'id')],
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                // Bỏ qua email của chính user đang sửa
                Rule::unique(User::class, 'email')->ignore($this->input('id')),
            ],
            'role' => ['required', Rule::enum(UserRole::class)],
            'status' => ['required', Rule::enum(UserStatus::class)],
            'teacher_status' => ['sometimes', Rule::enum(TeacherStatus::class)], // sometimes có nghĩa là chỉ thực hiện validate khi field đó được gửi lên trong request.
            'employment_date' => ['required', 'date'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', Rule::enum(UserGender::class)],
            'phone' => ['nullable', 'digits_between:1,11'],
            'address' => ['nullable', 'string'],
            'resignation_date' => ['nullable', 'date', 'after_or_equal:employment_date'],
            'subjects' => ['nullable', 'array'],
            'subjects.*' => ['integer', Rule::exists('subjects', 'id')->where('del_flg', 0)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => __('custom.email_registered'),
        ];
    }

    /**
     * Validate lỗi thì quay lại đúng màn hình edit của user đang sửa.
     * Mặc định Laravel quay về URL GET trước đó (/users), vì users/edit được mở bằng POST.
     */
    protected function getRedirectUrl(): string
    {
        return route('users/edit', ['id' => $this->input('id')]);
    }
}
