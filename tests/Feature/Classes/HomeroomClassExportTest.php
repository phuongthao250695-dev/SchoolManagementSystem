<?php

namespace Tests\Feature\Classes;

use App\Models\MClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentScores;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class HomeroomClassExportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Teacher $teacher;

    private MClass $class;

    private Semester $semester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->teacher = Teacher::create(['user_id' => $this->user->id, 'teacher_code' => '001', 'full_name' => 'Homeroom']);
        $this->class = MClass::create(['class_code' => '10A1-2026', 'class_name' => '10A1', 'grade_level' => 10, 'school_year' => '2026-2027', 'homeroom_teacher_id' => $this->teacher->id]);
        $this->semester = Semester::create(['name' => 'Term 1', 'school_year' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2026-12-31']);
    }

    public function test_export_contains_students_and_scores_of_each_subject(): void
    {
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Toán']);
        $assignment = TeachingAssignment::create(['teacher_id' => $this->teacher->id, 'class_id' => $this->class->id, 'subject_id' => $subject->id, 'semester_id' => $this->semester->id]);
        $student = Student::create(['student_code' => 'S1', 'full_name' => '=Alpha & <Beta>', 'gender' => 'female', 'class_id' => $this->class->id]);
        Student::create(['student_code' => 'S9', 'full_name' => 'Elsewhere']);
        $score = StudentScores::create(['teaching_assignment_id' => $assignment->id, 'student_id' => $student->id, 'total_score' => 8.25]);

        foreach ([['regular', 7], ['regular', 9.5], ['midterm', 0], ['final', 8]] as [$type, $value]) {
            DB::table('student_score_details')->insert(['student_score_id' => $score->id, 'score_type' => $type, 'score' => $value]);
        }

        $response = $this->actingAs($this->user)
            ->post(route('homeroom-class/export'), ['semester_id' => $this->semester->id])
            ->assertOk()
            ->assertDownload('scores-10a1-2026-term-1-2026-2027.xlsx');

        $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();

        $this->assertSame(['Toán', 'Regular', 'Total'], [$sheet->getCell('G1')->getValue(), $sheet->getCell('G2')->getValue(), $sheet->getCell('K2')->getValue()]);
        $this->assertEqualsCanonicalizing(['A1:A2', 'B1:B2', 'C1:C2', 'D1:D2', 'E1:E2', 'F1:F2', 'G1:K1'], array_values($sheet->getMergeCells()));
        $this->assertSame(
            ['S1', '=Alpha & <Beta>', 'Female', '10A1-2026', '2026-2027', 'Term 1', '7, 9.5', null, 0.0, 8.0, 8.25],
            array_map(fn (string $column) => $sheet->getCell($column.'3')->getValue(), range('A', 'K'))
        );
        // Chuỗi bắt đầu bằng "=" phải là text, không phải công thức
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B3')->getDataType());
        $this->assertSame(2 + 1, $sheet->getHighestRow());

        // Cột Total: tiêu đề in đậm, điểm chữ đỏ; cột khác giữ nguyên
        $this->assertTrue($sheet->getStyle('K2')->getFont()->getBold());
        $this->assertSame('FF0000', $sheet->getStyle('K3')->getFont()->getColor()->getRGB());
        $this->assertFalse($sheet->getStyle('J2')->getFont()->getBold());
        $this->assertSame('000000', $sheet->getStyle('J3')->getFont()->getColor()->getRGB());
    }

    public function test_export_rejects_semester_of_another_school_year(): void
    {
        $semester = Semester::create(['name' => 'Old', 'school_year' => '2024-2025', 'start_date' => '2024-09-01', 'end_date' => '2024-12-31']);

        $this->actingAs($this->user)
            ->postJson(route('homeroom-class/export'), ['semester_id' => $semester->id])
            ->assertNotFound();
    }

    public function test_export_requires_homeroom_class(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('homeroom-class/export'), ['semester_id' => $this->semester->id])
            ->assertNotFound();
    }
}
