<?php

namespace App\Http\Controllers\StudentScores;

use App\Enums\MClassStatus;
use App\Http\Controllers\Controller;
use App\Models\MClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentScores;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class StudentScoreController extends Controller
{
    protected $mClass;

    public function __construct()
    {
        $this->mClass = new MClass;
    }

    /**
     * Màn hình xem điểm học sinh của 1 class (admin).
     */
    public function index(Request $request): View|RedirectResponse
    {
        $request->validate([
            'id' => 'required|integer',
            'semester_id' => 'nullable|integer',
        ]);

        $class = $this->mClass->getClassInfoWithHomeroomTeacher((int) $request->input('id'));

        // Chỉ class Active (m_classes.status = 0) mới xem được điểm
        if ($class === [] || (int) $class['class_status'] !== MClassStatus::Active->value) {
            return redirect()->route('classes')->with('error', 'Class not found.');
        }

        // Semester trong năm học của class, mặc định chọn semester đầu tiên (mới nhất)
        $semesters = (new Semester)->getSemestersBySchoolYear((string) $class['school_year']);
        $semesterIds = array_column($semesters, 'id');
        $selectedSemesterId = (int) $request->input('semester_id');

        if (! in_array($selectedSemesterId, $semesterIds, true)) {
            $selectedSemesterId = $semesterIds[0] ?? null;
        }

        return view('student-scores.index', [
            'class' => $class,
            'semesters' => $semesters,
            'selectedSemesterId' => $selectedSemesterId,
            'students' => (new Student)->getStudentsByClassForScores((int) $class['id']),
        ]);
    }

    /**
     * Điểm của 1 student theo từng môn trong semester được chọn (AJAX, popup Scores).
     */
    public function scores(Request $request): JsonResponse
    {
        $request->validate([
            'id' => 'required|integer',
            'student_id' => 'required|integer',
            'semester_id' => 'required|integer',
        ]);

        try {
            $classId = (int) $request->input('id');
            $studentId = (int) $request->input('student_id');
            $class = $this->mClass->getClassInfoWithHomeroomTeacher($classId);

            // Class phải Active và student phải thuộc class
            if ($class === []
                || (int) $class['class_status'] !== MClassStatus::Active->value
                || ! (new Student)->existsInClass($studentId, $classId)) {
                return response()->json(['success' => false, 'message' => 'Student not found.'], 404);
            }

            $subjects = (new StudentScores)->getScoresBySubject($classId, $studentId, (int) $request->input('semester_id'));

            return response()->json([
                'success' => true,
                'html' => view('student-scores.partials.score-list', ['subjects' => $subjects])->render(),
            ]);
        } catch (Throwable $e) {
            report($e);
            Log::error('Load student scores failed', ['class_id' => $request->input('id'), 'student_id' => $request->input('student_id')]);

            return response()->json(['success' => false, 'message' => __('custom.error_processing')], 500);
        }
    }
}
