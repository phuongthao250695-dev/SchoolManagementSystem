<?php

namespace App\Http\Requests\TeachingAssignments;

use App\Models\Student;
use App\Models\StudentScores;
use App\Models\TeachingAssignment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateStudentScoreDetailRequest extends FormRequest
{
    /**
     * Quyền đã được kiểm tra ở route (middleware "role:user").
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * score_type lấy từ lang custom.score_type, score tối đa 2 chữ số thập phân (decimal(4,2)).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'teaching_assignment_id' => ['required', 'integer', Rule::exists(TeachingAssignment::class, 'id')],
            'student_id' => ['required', 'integer', Rule::exists(Student::class, 'id')],
            'student_score_id' => ['nullable', 'integer', Rule::exists(StudentScores::class, 'id')],
            'score_type' => ['required', 'string', Rule::in(array_keys(__('custom.score_type')))],
            'score' => ['required', 'numeric', 'between:0,10', 'decimal:0,2'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
