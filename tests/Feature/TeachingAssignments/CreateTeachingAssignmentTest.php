<?php

namespace Tests\Feature\TeachingAssignments;

use App\Models\MClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateTeachingAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Semester $semester;

    private Teacher $teacher;

    private MClass $class10;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->semester = Semester::create([
            'name' => 'Current Term',
            'school_year' => '2026-2027',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
        ]);
        $user = User::factory()->create(['name' => 'Alice Teacher']);
        $this->teacher = Teacher::create(['user_id' => $user->id, 'teacher_code' => '001', 'full_name' => 'Alice Teacher']);
        $this->class10 = MClass::create(['class_code' => '10A1-2026', 'class_name' => '10A1', 'grade_level' => 10, 'school_year' => '2026-2027']);
        $this->subject = Subject::create(['code' => 'MATH', 'name' => 'Mathematics']);
    }

    /**
     * @return array<string, int>
     */
    private function payload(array $override = []): array
    {
        return $override + [
            'class_id' => $this->class10->id,
            'teacher_id' => $this->teacher->id,
            'subject_id' => $this->subject->id,
            'semester_id' => $this->semester->id,
        ];
    }

    // ---- Màn hình create ----

    public function test_admin_can_view_create_page_with_current_semester(): void
    {
        $this->actingAs($this->admin)
            ->get(route('teaching-assignments/create', ['per_page' => 20]))
            ->assertOk()
            ->assertSee('Teaching Assignment Information')
            ->assertSee('Please select a class of the current school year.')
            ->assertSee('Current Term (2026-2027)')
            ->assertSee('name="semester_id" value="'.$this->semester->id.'"', false)
            ->assertSee('name="per_page" value="20"', false);
    }

    public function test_normal_user_cannot_create_teaching_assignment(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('teaching-assignments/create'))->assertRedirect();
        $this->actingAs($user)->post(route('teaching-assignments/store'), $this->payload())->assertRedirect();
        $this->assertDatabaseCount('teaching_assignments', 0);
    }

    // ---- Select2 class theo level ----

    public function test_class_options_filtered_by_level_and_not_deleted(): void
    {
        MClass::create(['class_code' => '11A1-2026', 'class_name' => '11A1', 'grade_level' => 11, 'school_year' => '2026-2027']);
        MClass::create(['class_code' => '10A2-2026', 'class_name' => '10A2', 'grade_level' => 10, 'school_year' => '2026-2027'])
            ->forceFill(['del_flg' => 1])->save();
        // Class của năm học cũ vẫn được trả về (không giới hạn school_year)
        MClass::create(['class_code' => '10A3-2020', 'class_name' => '10A3', 'grade_level' => 10, 'school_year' => '2020-2021']);

        $this->actingAs($this->admin)
            ->postJson(route('teaching-assignments/create-class-options'), ['grade_level' => 10])
            ->assertOk()
            ->assertJsonCount(2, 'results')
            ->assertJsonPath('results.0.text', '10A1 (10A1-2026)');

        $this->actingAs($this->admin)
            ->postJson(route('teaching-assignments/create-class-options'), ['grade_level' => 10, 'keyword' => '10A3-2020'])
            ->assertJsonCount(1, 'results');
    }

    public function test_class_options_empty_without_level_and_rejects_invalid_level(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('teaching-assignments/create-class-options'))
            ->assertOk()
            ->assertJsonCount(0, 'results');

        $this->actingAs($this->admin)
            ->postJson(route('teaching-assignments/create-class-options'), ['grade_level' => 9])
            ->assertStatus(422);
    }

    // ---- Store ----

    public function test_store_creates_teaching_assignment(): void
    {
        $this->actingAs($this->admin)
            ->post(route('teaching-assignments/store'), $this->payload() + ['grade_level' => 10, 'per_page' => 20])
            ->assertRedirect(route('teaching-assignments', ['per_page' => 20]))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('teaching_assignments', $this->payload() + ['del_flg' => 0]);
    }

    public function test_store_requires_existing_ids(): void
    {
        $this->actingAs($this->admin)
            ->from(route('teaching-assignments/create'))
            ->post(route('teaching-assignments/store'), ['class_id' => 999, 'teacher_id' => 999, 'subject_id' => 999, 'semester_id' => 999])
            ->assertRedirect(route('teaching-assignments/create'))
            ->assertSessionHasErrors(['class_id', 'teacher_id', 'subject_id', 'semester_id']);

        $this->actingAs($this->admin)
            ->post(route('teaching-assignments/store'), [])
            ->assertSessionHasErrors(['class_id', 'teacher_id', 'subject_id', 'semester_id']);

        $this->assertDatabaseCount('teaching_assignments', 0);
    }

    public function test_store_rejects_duplicate_assignment(): void
    {
        $this->actingAs($this->admin)->post(route('teaching-assignments/store'), $this->payload());

        $this->actingAs($this->admin)
            ->post(route('teaching-assignments/store'), $this->payload())
            ->assertRedirect(route('teaching-assignments/create', ['per_page' => 10]))
            ->assertSessionHas('error', 'This teaching assignment already exists.');

        $this->assertDatabaseCount('teaching_assignments', 1);
    }
}
