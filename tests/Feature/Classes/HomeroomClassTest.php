<?php

namespace Tests\Feature\Classes;

use App\Models\MClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeroomClassTest extends TestCase
{
    use RefreshDatabase;

    private const NOT_ASSIGNED = 'You are not currently the homeroom teacher of any class.';

    private User $user;

    private MClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $teacher = Teacher::create(['user_id' => $this->user->id, 'teacher_code' => '001', 'full_name' => 'Homeroom']);
        $this->class = MClass::create(['class_code' => '10A1-2026', 'class_name' => '10A1', 'grade_level' => 10, 'school_year' => '2026-2027', 'homeroom_teacher_id' => $teacher->id]);
    }

    // ---- Authorization ----

    public function test_admin_cannot_open_homeroom_class(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('homeroom-class'))
            ->assertRedirect();
    }

    // ---- Màn hình ----

    public function test_homeroom_teacher_sees_class_sections(): void
    {
        Student::create(['student_code' => 'S1', 'full_name' => 'Alpha Student', 'class_id' => $this->class->id]);

        $this->actingAs($this->user)
            ->get(route('homeroom-class'))
            ->assertOk()
            ->assertSee(['10A1-2026', 'Alpha Student', 'Assignments History'])
            ->assertDontSee(['Change Assignments', self::NOT_ASSIGNED]);
    }

    public function test_inactive_class_shows_not_assigned_message(): void
    {
        $this->class->forceFill(['status' => 1])->save();

        $this->actingAs($this->user)
            ->get(route('homeroom-class'))
            ->assertOk()
            ->assertSee(self::NOT_ASSIGNED)
            ->assertDontSee('10A1-2026');
    }

    public function test_user_without_teacher_shows_not_assigned_message(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('homeroom-class'))
            ->assertOk()
            ->assertSee(self::NOT_ASSIGNED);
    }

    // ---- Popup Scores (AJAX) ----

    public function test_scores_only_for_student_of_own_homeroom_class(): void
    {
        $semester = Semester::create(['name' => 'Term 1', 'school_year' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2026-12-31']);
        $own = Student::create(['student_code' => 'S1', 'full_name' => 'Alpha', 'class_id' => $this->class->id]);
        $other = Student::create(['student_code' => 'S9', 'full_name' => 'Elsewhere']);

        $this->actingAs($this->user)
            ->postJson(route('homeroom-class/scores'), ['student_id' => $own->id, 'semester_id' => $semester->id])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($this->user)
            ->postJson(route('homeroom-class/scores'), ['student_id' => $other->id, 'semester_id' => $semester->id])
            ->assertNotFound();
    }

    // ---- Popup Detail (AJAX) ----

    public function test_student_information_only_for_student_of_own_homeroom_class(): void
    {
        $own = Student::create(['student_code' => 'S1', 'full_name' => 'Alpha', 'class_id' => $this->class->id, 'date_of_birth' => '2011-03-05', 'gender' => 'female', 'parent_email' => 'parent@example.com']);
        $other = Student::create(['student_code' => 'S9', 'full_name' => 'Elsewhere']);

        $html = $this->actingAs($this->user)
            ->postJson(route('student_information'), ['student_id' => $own->id])
            ->assertOk()
            ->json('html');

        foreach (['S1', '05/03/2011', 'Female', 'parent@example.com'] as $value) {
            $this->assertStringContainsString($value, $html);
        }

        $this->actingAs($this->user)
            ->postJson(route('student_information'), ['student_id' => $other->id])
            ->assertNotFound();
    }
}
