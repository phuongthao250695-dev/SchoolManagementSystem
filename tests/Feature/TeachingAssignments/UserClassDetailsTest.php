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

    // ---- Delete score detail ----

    private function createDetail(): int
    {
        $this->actingAs($this->user)
            ->postJson(route('teaching-assignments-user/classes/details/store'), $this->payload())
            ->assertOk();

        return (int) DB::table('student_score_details')->value('id');
    }

    public function test_user_can_delete_score_detail(): void
    {
        $id = $this->createDetail();

        $this->actingAs($this->user)
            ->postJson(route('student_score_details/delete'), ['teaching_assignment_id' => $this->assignmentId, 'id' => $id])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'url' => route('teaching-assignments-user/classes/details', ['id' => $this->assignmentId]),
            ]);

        $this->assertDatabaseHas('student_score_details', ['id' => $id, 'del_flg' => 1, 'del_by' => $this->user->id]);
        $this->assertNotNull(DB::table('student_score_details')->value('del_at'));

        // Dòng đã xóa không còn trong popup Scores Detail
        $this->actingAs($this->user)
            ->postJson(route('teaching-assignments-user/classes/details/scores'), [
                'teaching_assignment_id' => $this->assignmentId,
                'student_score_id' => DB::table('student_scores')->value('id'),
            ])
            ->assertStatus(404);
    }

    public function test_user_cannot_delete_other_users_score_detail(): void
    {
        $id = $this->createDetail();

        $this->actingAs(User::factory()->create())
            ->postJson(route('student_score_details/delete'), ['teaching_assignment_id' => $this->assignmentId, 'id' => $id])
            ->assertStatus(422);

        $this->assertDatabaseHas('student_score_details', ['id' => $id, 'del_flg' => 0]);
    }

    public function test_score_detail_cannot_be_deleted_when_class_is_not_active(): void
    {
        $id = $this->createDetail();
        DB::table('m_classes')->update(['status' => 1]);

        $this->actingAs($this->user)
            ->postJson(route('student_score_details/delete'), ['teaching_assignment_id' => $this->assignmentId, 'id' => $id])
            ->assertStatus(422);

        $this->assertDatabaseHas('student_score_details', ['id' => $id, 'del_flg' => 0]);
    }

    // ---- Total score ----

    public function test_total_score_is_recalculated_after_add_and_delete(): void
    {
        foreach ([['regular', 8], ['regular', 9], ['fifteen_minute', 7], ['fifteen_minute', 6], ['midterm', 8], ['final', 9]] as [$type, $score]) {
            $this->actingAs($this->user)
                ->postJson(route('teaching-assignments-user/classes/details/store'), $this->payload(['score_type' => $type, 'score' => (string) $score]))
                ->assertOk();
        }

        // (8 + 9 + 7 + 6 + 8*2 + 9*3) / 9 = 8.11
        $this->assertEquals(8.11, DB::table('student_scores')->value('total_score'));
        $this->actingAs($this->user)
            ->get(route('teaching-assignments-user/classes/details', ['id' => $this->assignmentId]))
            ->assertSee('8.11');

        // Xóa điểm final: 46 / 6 = 7.67
        $this->deleteDetail((int) DB::table('student_score_details')->where('score_type', 'final')->value('id'));
        $this->assertEquals(7.67, DB::table('student_scores')->value('total_score'));

        // Xóa hết điểm thì total_score về null
        foreach (DB::table('student_score_details')->where('del_flg', 0)->pluck('id') as $id) {
            $this->deleteDetail((int) $id);
        }
        $this->assertNull(DB::table('student_scores')->value('total_score'));
    }

    private function deleteDetail(int $id): void
    {
        $this->actingAs($this->user)
            ->postJson(route('student_score_details/delete'), ['teaching_assignment_id' => $this->assignmentId, 'id' => $id])
            ->assertOk();
    }
}
