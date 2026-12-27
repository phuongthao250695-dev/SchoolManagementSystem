<?php

namespace Tests\Feature\StudentScores;

use App\Models\MClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentScoreTest extends TestCase
{
    use RefreshDatabase;

    private MClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->class = MClass::create(['class_code' => '10A1-2026', 'class_name' => '10A1', 'grade_level' => 10, 'school_year' => '2026-2027']);
    }

    // ---- Authorization ----

    public function test_role_user_cannot_open_student_scores(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('student_scores'), ['id' => $this->class->id])
            ->assertRedirect();
    }

    // ---- Màn hình ----

    public function test_admin_sees_class_semesters_and_students_ordered_by_code(): void
    {
        Semester::create(['name' => 'Term 1', 'school_year' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2026-12-31']);
        Semester::create(['name' => 'Other Year Term', 'school_year' => '2025-2026', 'start_date' => '2025-09-01', 'end_date' => '2025-12-31']);
        Student::create(['student_code' => 'S2', 'full_name' => 'Bravo Student', 'class_id' => $this->class->id]);
        Student::create(['student_code' => 'S1', 'full_name' => 'Alpha Student', 'class_id' => $this->class->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('student_scores'), ['id' => $this->class->id])
            ->assertOk()
            ->assertSee('10A1-2026')
            ->assertSee('Term 1')
            ->assertDontSee('Other Year Term')
            ->assertSeeInOrder(['Alpha Student', 'Bravo Student']);
    }

    public function test_inactive_class_redirects_back_to_classes(): void
    {
        $this->class->forceFill(['status' => 1])->save();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('student_scores'), ['id' => $this->class->id])
            ->assertRedirect(route('classes'));
    }

    // ---- Button Scores ở /classes ----

    public function test_scores_button_only_shows_for_active_class(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('classes'))->assertSee(route('student_scores'));

        $this->class->forceFill(['status' => 1])->save();

        $this->actingAs($admin)->get(route('classes'))->assertDontSee(route('student_scores'));
    }

    // ---- Popup Scores (AJAX) ----

    public function test_scores_popup_groups_scores_by_subject_for_selected_semester(): void
    {
        $semester = Semester::create(['name' => 'Term 1', 'school_year' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2026-12-31']);
        $other = Semester::create(['name' => 'Term 2', 'school_year' => '2026-2027', 'start_date' => '2027-01-01', 'end_date' => '2027-05-31']);
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathematics']);
        $teacher = Teacher::create(['user_id' => User::factory()->create()->id, 'teacher_code' => '001', 'full_name' => 'T']);
        $student = Student::create(['student_code' => 'S1', 'full_name' => 'Alpha', 'class_id' => $this->class->id]);

        $taId = DB::table('teaching_assignments')->insertGetId([
            'teacher_id' => $teacher->id, 'class_id' => $this->class->id, 'subject_id' => $subject->id,
            'semester_id' => $semester->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $ssId = DB::table('student_scores')->insertGetId([
            'teaching_assignment_id' => $taId, 'student_id' => $student->id, 'total_score' => 7.63, 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ([['regular', 8], ['regular', 9.5], ['final', 7]] as [$type, $score]) {
            DB::table('student_score_details')->insert([
                'student_score_id' => $ssId, 'score_type' => $type, 'score' => $score, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $admin = User::factory()->admin()->create();
        $payload = ['id' => $this->class->id, 'student_id' => $student->id];

        $this->actingAs($admin)
            ->postJson(route('student_scores/scores'), $payload + ['semester_id' => $semester->id])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertSee('Mathematics')
            ->assertSee('8, 9.5')
            ->assertSee('Total Score')
            ->assertSee('7.63');

        // Semester khác không có phân công nên không có môn nào
        $this->actingAs($admin)
            ->postJson(route('student_scores/scores'), $payload + ['semester_id' => $other->id])
            ->assertOk()
            ->assertDontSee('Mathematics');
    }

    public function test_scores_popup_rejects_student_of_another_class(): void
    {
        $student = Student::create(['student_code' => 'S9', 'full_name' => 'Elsewhere']);

        $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('student_scores/scores'), ['id' => $this->class->id, 'student_id' => $student->id, 'semester_id' => 1])
            ->assertNotFound();
    }
}
