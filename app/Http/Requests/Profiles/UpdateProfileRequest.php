<?php

namespace App\Http\Requests\Profiles;

use App\Enums\UserGender;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Quyền đã được kiểm tra ở route (middleware "auth"), user chỉ sửa được profile của chính mình.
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
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                // Bỏ qua email của chính user đang đăng nhập
                Rule::unique(User::class, 'email')->ignore($this->user()->id),
            ],
            // Để trống thì giữ nguyên password hiện tại
            'password' => ['nullable', 'string', Password::defaults()],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', Rule::enum(UserGender::class)],
            'phone' => ['nullable', 'digits_between:1,11'],
            'address' => ['nullable', 'string'],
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
}
