<?php

namespace App\Http\Requests\Students;

use App\Enums\StudentGender;
use App\Models\MClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateStudentRequest extends FormRequest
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
            'full_name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', Rule::enum(StudentGender::class)],
            'address' => ['nullable', 'string', 'max:255'],
            'parent_name' => ['nullable', 'string', 'max:255'],
            'parent_phone' => ['nullable', 'digits_between:1,11'],
            'parent_email' => ['nullable', 'string', 'email', 'max:255'],
            'class_id' => ['required', 'integer', Rule::exists(MClass::class, 'id')->where('del_flg', 0)],
        ];
    }
}
