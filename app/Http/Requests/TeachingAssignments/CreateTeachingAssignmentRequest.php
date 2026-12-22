<?php

namespace App\Http\Requests\TeachingAssignments;

use App\Models\MClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateTeachingAssignmentRequest extends FormRequest
{
    /**
     * Quyền đã được kiểm tra ở route (middleware "role:admin").
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Chỉ ràng buộc id thuộc bảng tương ứng.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'class_id' => ['required', 'integer', Rule::exists(MClass::class, 'id')],
            'teacher_id' => ['required', 'integer', Rule::exists(Teacher::class, 'id')],
            'subject_id' => ['required', 'integer', Rule::exists(Subject::class, 'id')],
            'semester_id' => ['required', 'integer', Rule::exists(Semester::class, 'id')],
        ];
    }
}
