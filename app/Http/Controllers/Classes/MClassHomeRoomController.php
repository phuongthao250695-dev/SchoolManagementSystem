<?php

namespace App\Http\Controllers\Classes;

use App\Enums\TeacherStatus;
use App\Exports\StudentScoreExport;
use App\Http\Controllers\Controller;
use App\Models\MClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentScores;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class MClassHomeRoomController extends Controller
{
    protected $mClass;

    public function __construct()
    {
        $this->mClass = new MClass;
    }

    /**
     * Màn hình xem thông tin lớp mà user đang chủ nhiệm (role user).
     */
    public function index(Request $request): View
    {
        $request->validate([
            'semester_id' => 'nullable|integer',
        ]);

        $class = $this->getHomeroomClass((int) $request->user()->id);

        // Không chủ nhiệm lớp Active nào -> view chỉ hiển thị message
        if ($class === []) {
            return view('homeroom-class.index', ['class' => []]);
        }

        // Semester trong năm học của class, mặc định chọn semester đầu tiên (mới nhất)
        $semesters = (new Semester)->getSemestersBySchoolYear((string) $class['school_year']);
        $semesterIds = array_column($semesters, 'id');
        $selectedSemesterId = (int) $request->input('semester_id');

        if (! in_array($selectedSemesterId, $semesterIds, true)) {
            $selectedSemesterId = $semesterIds[0] ?? null;
        }

        return view('homeroom-class.index', [
            'class' => $class,
            'semesters' => $semesters,
            'selectedSemesterId' => $selectedSemesterId,
            'students' => (new Student)->getStudentsByClassForScores((int) $class['id']),
            'assignments' => (new TeachingAssignment)->getAssignmentsByClass((int) $class['id']),
            'historyAssignments' => (new TeachingAssignment)->getHistoryAssignmentsByClass((int) $class['id']),
        ]);
    }

    /**
     * Điểm của 1 student theo từng môn trong semester được chọn (AJAX, popup Scores).
     * Class luôn lấy theo user đang đăng nhập, không nhận class id từ request.
     */
    public function scores(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|integer',
            'semester_id' => 'required|integer',
        ]);

        try {
            $class = $this->getHomeroomClass((int) $request->user()->id);
            $studentId = (int) $request->input('student_id');

            if ($class === [] || ! (new Student)->existsInClass($studentId, (int) $class['id'])) {
                return response()->json(['success' => false, 'message' => 'Student not found.'], 404);
            }

            $subjects = (new StudentScores)->getScoresBySubject((int) $class['id'], $studentId, (int) $request->input('semester_id'));

            return response()->json([
                'success' => true,
                'html' => view('student-scores.partials.score-list', ['subjects' => $subjects])->render(),
            ]);
        } catch (Throwable $e) {
            report($e);
            Log::error('Load homeroom student scores failed', ['student_id' => $request->input('student_id')]);

            return response()->json(['success' => false, 'message' => __('custom.error_processing')], 500);
        }
    }

    /**
     * Thông tin 1 student của lớp chủ nhiệm (AJAX, popup Detail).
     */
    public function studentInformation(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|integer',
        ]);

        try {
            $class = $this->getHomeroomClass((int) $request->user()->id);
            $studentId = (int) $request->input('student_id');
            $student = new Student;

            // Chỉ xem được student chưa bị xóa của lớp mình chủ nhiệm
            if ($class === [] || ! $student->existsInClass($studentId, (int) $class['id'])) {
                return response()->json(['success' => false, 'message' => 'Student not found.'], 404);
            }

            return response()->json([
                'success' => true,
                'html' => view('homeroom-class.partials.student-information', ['student' => $student->getStudentDetail($studentId)])->render(),
            ]);
        } catch (Throwable $e) {
            report($e);
            Log::error('Load homeroom student information failed', ['student_id' => $request->input('student_id')]);

            return response()->json(['success' => false, 'message' => __('custom.error_processing')], 500);
        }
    }

    /**
     * Export Excel students và điểm của lớp chủ nhiệm trong semester được chọn (AJAX, trả file).
     * Class luôn lấy theo user đang đăng nhập, không nhận class id từ request.
     */
    public function export(Request $request): BinaryFileResponse|JsonResponse
    {
        $request->validate([
            'semester_id' => 'required|integer',
        ]);

        try {
            $class = $this->getHomeroomClass((int) $request->user()->id);
            $export = $class === []
                ? null
                : StudentScoreExport::make((int) $class['id'], (int) $request->input('semester_id'));

            if ($export === null) {
                return response()->json(['success' => false, 'message' => 'Data not found.'], 404);
            }

            return $export->download();
        } catch (Throwable $e) {
            report($e);
            Log::error('Export homeroom student scores failed', ['semester_id' => $request->input('semester_id')]);

            return response()->json(['success' => false, 'message' => __('custom.error_processing')], 500);
        }
    }

    /**
     * Lớp Active mà user đang chủ nhiệm (teacher phải đang công tác), trả [] nếu không có.
     *
     * @return array<string, mixed>
     */
    private function getHomeroomClass(int $userId): array
    {
        $teacher = (new Teacher)->getByUserId($userId);

        if ($teacher === null || (int) $teacher->status !== TeacherStatus::Working->value) {
            return [];
        }

        $class = $this->mClass->getActiveHomeroomClassByTeacher($teacher->id);

        return $class === null ? [] : $this->mClass->getClassInfoWithHomeroomTeacher((int) $class['id']);
    }
}
