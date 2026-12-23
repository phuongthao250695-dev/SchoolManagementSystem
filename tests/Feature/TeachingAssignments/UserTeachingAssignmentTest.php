<?php

namespace Tests\Feature\TeachingAssignments;

use App\Models\MClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserTeachingAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Semester $current;

    private function assign(Teacher $teacher, Semester $semester, MClass $class, Subject $subject): void
    {
        DB::table('teaching_assignments')->insert([
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->current = Semester::create([
            'name' => 'Current Term',
            'school_year' => '2026-2027',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
        ]);
        $class = MClass::create(['class_code' => '10A1-2026', 'class_name' => '10A1', 'grade_level' => 10, 'school_year' => '2026-2027']);
        $math = Subject::create(['code' => 'MATH', 'name' => 'Mathematics']);
        $physics = Subject::create(['code' => 'PHY', 'name' => 'Physics']);

        $this->user = User::factory()->create();
        $mine = Teacher::create(['user_id' => $this->user->id, 'teacher_code' => '001', 'full_name' => 'Mine']);
        $other = Teacher::create(['user_id' => User::factory()->create()->id, 'teacher_code' => '002', 'full_name' => 'Other']);

        $this->assign($mine, $this->current, $class, $math);
        $this->assign($other, $this->current, $class, $physics);
    }

    // ---- Authorization ----

    public function test_admin_is_redirected_to_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('teaching-assignments-user'))
            ->assertRedirect(route('dashboard'));
    }

    // ---- List ----

    public function test_user_sees_only_own_assignments_and_enter_scores_button(): void
    {
        $this->actingAs($this->user)
            ->get(route('teaching-assignments-user'))
            ->assertOk()
            ->assertSee('Mathematics')
            ->assertDontSee('Physics')
            ->assertSee('Enter Scores');
    }

    public function test_search_filters_by_subject(): void
    {
        $physicsId = Subject::where('code', 'PHY')->value('id');

        $this->actingAs($this->user)
            ->postJson(route('teaching-assignments-user/search'), ['subject_id' => $physicsId])
            ->assertOk()
            ->assertJson(['success' => true, 'total' => 0]);
    }
}
