<?php

namespace App\Http\Requests\Classes;

use App\Enums\MClassGradeLevel;
use App\Enums\UserStatus;
use App\Models\MClass;
use App\Models\Teacher;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateMClassRequest extends FormRequest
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
            'class_code' => ['required', 'string', 'max:50', Rule::unique(MClass::class, 'class_code')],
            'class_name' => ['required', 'string', 'max:100'],
            'grade_level' => ['required', Rule::enum(MClassGradeLevel::class)],
            'school_year' => ['required', 'string', 'max:20'],
            // Không chọn giáo viên chủ nhiệm -> NULL
            'homeroom_teacher_id' => [
                'nullable',
                'integer',
                // Teacher phải tồn tại và user của teacher đang active (users.status = 0)
                Rule::exists(Teacher::class, 'id')->where(
                    fn (Builder $query) => $query->whereIn('user_id', fn (Builder $sub) => $sub->select('id')
                        ->from('users')
                        ->where('status', UserStatus::active->value))
                ),
                // Mỗi teacher chỉ chủ nhiệm 1 class
                Rule::unique(MClass::class, 'homeroom_teacher_id'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'homeroom_teacher_id.integer' => __('custom.homeroom_teacher_invalid'),
            'homeroom_teacher_id.exists' => __('custom.homeroom_teacher_invalid'),
            'homeroom_teacher_id.unique' => __('custom.homeroom_teacher_assigned'),
        ];
    }
}
