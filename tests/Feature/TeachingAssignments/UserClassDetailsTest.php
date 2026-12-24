<?php

namespace Tests\Feature\TeachingAssignments;

use App\Models\MClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserClassDetailsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private int $assignmentId;

    private int $studentId;

    protected function setUp(): void
    {
        parent::setUp();

        $semester = Semester::create([
            'name' => 'Current Term',
            'school_year' => '2026-2027',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
        ]);
        $class = MClass::create(['class_code' => '10A1-2026', 'class_name' => '10A1', 'grade_level' => 10, 'school_year' => '2026-2027']);
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathematics']);

        $this->user = User::factory()->create();
        $teacher = Teacher::create(['user_id' => $this->user->id, 'teacher_code' => '001', 'full_name' => 'Mine']);

        $this->assignmentId = DB::table('teaching_assignments')->insertGetId([
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->studentId = Student::create(['student_code' => 'S1', 'full_name' => 'Student One', 'class_id' => $class->id])->id;
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'teaching_assignment_id' => $this->assignmentId,
            'student_id' => $this->studentId,
            'student_score_id' => '',
            'score_type' => 'regular',
            'score' => '8.5',
            'description' => 'Quiz',
        ], $override);
    }

    public function test_details_page_shows_enter_scores_popup(): void
    {
        $this->actingAs($this->user)
            ->post(route('teaching-assignments-user/classes/details'), ['id' => $this->assignmentId])
            ->assertOk()
            ->assertSee('scorePopup')
            ->assertSee('Student One');
    }

    public function test_save_creates_student_score_and_detail_once(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('teaching-assignments-user/classes/details/store'), $this->payload())
            ->assertOk()
            ->assertJson(['success' => true]);

        // Lần 2 dùng lại student_scores đã có, chỉ thêm detail
        $this->actingAs($this->user)
            ->postJson(route('teaching-assignments-user/classes/details/store'), $this->payload(['score_type' => 'final', 'score' => '9']))
            ->assertOk();

        $this->assertDatabaseCount('student_scores', 1);
        $this->assertDatabaseCount('student_score_details', 2);
    }

    public function test_save_rejects_invalid_input(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('teaching-assignments-user/classes/details/store'), $this->payload(['score_type' => 'bogus', 'score' => '11.555']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['score_type', 'score']);
    }

    public function test_user_cannot_save_for_other_users_assignment(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('teaching-assignments-user/classes/details/store'), $this->payload())
            ->assertStatus(422);

        $this->assertDatabaseCount('student_scores', 0);
    }

    // ---- Scores detail ----

    public function test_score_details_returns_mapped_score_type_rows(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('teaching-assignments-user/classes/details/store'), $this->payload(['score_type' => 'fifteen_minute', 'score' => '7.5']))
            ->assertOk();
        $studentScoreId = DB::table('student_scores')->value('id');

        $this->actingAs($this->user)
            ->postJson(route('teaching-assignments-user/classes/details/scores'), [
                'teaching_assignment_id' => $this->assignmentId,
                'student_score_id' => $studentScoreId,
            ])
            ->assertOk()
            ->assertJson(['success' => true])
            ->assertSee('Fifteen Minute', false)
            ->assertSee('7.5', false);
    }

    public function test_score_details_returns_error_when_no_data(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('teaching-assignments-user/classes/details/scores'), [
                'teaching_assignment_id' => $this->assignmentId,
                'student_score_id' => 999,
            ])
            ->assertStatus(404)
            ->assertJson(['success' => false]);
    }

    public function test_detail_button_is_disabled_without_scores(): void
    {
        $this->actingAs($this->user)
            ->post(route('teaching-assignments-user/classes/details'), ['id' => $this->assignmentId])
            ->assertOk()
            ->assertSee('js-score-detail', false)
            ->assertSeeInOrder(['data-student-score-id=""', 'disabled'], false);
    }
}
