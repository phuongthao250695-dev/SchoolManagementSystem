<?php

namespace App\Http\Controllers\StudentScores;

use App\Enums\MClassStatus;
use App\Http\Controllers\Controller;
use App\Models\MClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentScoreDetails;
use App\Models\StudentScores;
use App\Models\TeachingAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    /**
     * Xóa 1 dòng điểm chi tiết (xóa logic: del_flg = 1), gọi bằng AJAX từ popup Scores Detail (role user).
     * Điều kiện giống nhập điểm: assignment của chính user, semesters.status = 0 và m_classes.status = 0.
     */
    public function delete(Request $request): JsonResponse
    {
        $request->validate([
            'teaching_assignment_id' => 'required|integer',
            'id' => 'required|integer',
        ]);

        // Xóa điểm và tính lại total_score phải cùng thành công hoặc cùng rollback
        DB::beginTransaction();

        try {
            $teachingAssignmentId = (int) $request->input('teaching_assignment_id');
            $userId = (int) $request->user()->id;

            $assignment = (new TeachingAssignment)->getAssignmentByUser($teachingAssignmentId, $userId);
            $class = $assignment === [] ? [] : $this->mClass->getClassInfoWithHomeroomTeacher((int) $assignment['class_id']);

            if ($class === [] || (int) $assignment['semester_status'] !== 0 || (int) $class['class_status'] !== 0) {
                DB::rollBack();

                return response()->json(['success' => false, 'message' => 'Unable to delete scores for this teaching assignment.'], 422);
            }

            $detail = (new StudentScoreDetails)->deleteDetail((int) $request->input('id'), $teachingAssignmentId, $userId);

            if ($detail === false) {
                DB::rollBack();

                return response()->json(['success' => false, 'message' => 'Score not found.'], 404);
            }

            (new StudentScores)->updateTotalScore((int) $detail->student_score_id);

            DB::commit();

            Log::info('Student score detail deleted (del_flg = 1).', [
                'student_score_detail_id' => $detail->id,
                'deleted_by' => $userId,
            ]);

            session()->flash('status', 'Score deleted successfully.');

            return response()->json([
                'success' => true,
                'url' => route('teaching-assignments-user/classes/details', ['id' => $teachingAssignmentId]),
            ]);
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);
            Log::error('Delete student score detail failed', ['student_score_detail_id' => $request->input('id')]);

            return response()->json(['success' => false, 'message' => __('custom.error_processing')], 500);
        }
    }
}
