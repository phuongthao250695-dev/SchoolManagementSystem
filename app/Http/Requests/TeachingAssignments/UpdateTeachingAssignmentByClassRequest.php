<?php

namespace App\Http\Requests\TeachingAssignments;

use App\Models\MClass;
use App\Models\Semester;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeachingAssignmentByClassRequest extends FormRequest
{
    /**
     * Quyền đã được kiểm tra ở route (middleware "role:admin").
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Chỉ ràng buộc id thuộc bảng tương ứng. Môn học không đổi nên không nhận subject_id.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', Rule::exists(TeachingAssignment::class, 'id')],
            'class_id' => ['required', 'integer', Rule::exists(MClass::class, 'id')],
            'semester_id' => ['required', 'integer', Rule::exists(Semester::class, 'id')],
            'teacher_id' => ['required', 'integer', Rule::exists(Teacher::class, 'id')],
        ];
    }
}
