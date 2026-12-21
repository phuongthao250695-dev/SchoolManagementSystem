<?php

namespace Tests\Feature\Classes;

use App\Models\MClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditMClassTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    private function createTeacher(string $code, string $name): Teacher
    {
        $user = User::factory()->create(['name' => $name]);

        return Teacher::create(['user_id' => $user->id, 'teacher_code' => $code, 'full_name' => $name]);
    }

    private function createClass(string $code, ?Teacher $teacher = null): MClass
    {
        return MClass::create([
            'class_code' => $code,
            'class_name' => $code.' name',
            'grade_level' => 10,
            'school_year' => '2026-2027',
            'homeroom_teacher_id' => $teacher?->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validData(MClass $class, array $overrides = []): array
    {
        return array_merge([
            'id' => $class->id,
            'class_code' => $class->class_code,
            'class_name' => 'Renamed',
            'grade_level' => 11,
            'school_year' => '2027-2028',
            'homeroom_teacher_id' => $class->homeroom_teacher_id,
            'per_page' => 20,
            'sort' => 'class_name',
            'direction' => 'desc',
        ], $overrides);
    }

    public function test_edit_page_shows_class_and_teacher(): void
    {
        $teacher = $this->createTeacher('T001', 'Teacher One');
        $class = $this->createClass('C1', $teacher);

        $this->actingAs($this->admin)->post(route('classes/edit'), ['id' => $class->id])
            ->assertOk()
            ->assertSee('C1')
            ->assertSee('T001')
            ->assertSee('Teacher One');
    }

    public function test_edit_page_lists_only_active_students_of_class(): void
    {
        $class = $this->createClass('C1');
        $other = $this->createClass('C2');

        $student = Student::create(['student_code' => 'S-ACTIVE', 'full_name' => 'Active', 'date_of_birth' => '2010-03-25', 'class_id' => $class->id]);
        Student::create(['student_code' => 'S-DELETED', 'full_name' => 'Deleted', 'class_id' => $class->id])
            ->forceFill(['del_flg' => 1])->save();
        Student::create(['student_code' => 'S-OTHER', 'full_name' => 'Other', 'class_id' => $other->id]);

        $this->actingAs($this->admin)->post(route('classes/edit'), ['id' => $class->id])
            ->assertOk()
            ->assertSee('S-ACTIVE')
            ->assertSee('25/03/2010')
            ->assertSee('form="studentDetailForm" name="id" value="'.$student->id.'"', false)
            ->assertDontSee('S-DELETED')
            ->assertDontSee('S-OTHER');
    }

    public function test_edit_page_without_students_shows_empty_message(): void
    {
        $class = $this->createClass('C1');

        $this->actingAs($this->admin)->post(route('classes/edit'), ['id' => $class->id])
            ->assertOk()
            ->assertSee('No students found.');
    }

    public function test_edit_unknown_class_redirects_with_error(): void
    {
        $this->actingAs($this->admin)->post(route('classes/edit'), ['id' => 999])
            ->assertRedirect(route('classes', ['per_page' => 10]))
            ->assertSessionHas('error', 'Class not found.');
    }

    public function test_update_saves_and_returns_to_list(): void
    {
        $teacher = $this->createTeacher('T001', 'Teacher One');
        $class = $this->createClass('C1', $teacher);

        $this->actingAs($this->admin)->post(route('classes/update'), $this->validData($class))
            ->assertRedirect(route('classes', ['per_page' => 20, 'sort' => 'class_name', 'direction' => 'desc']))
            ->assertSessionHas('status', 'Class updated successfully.');

        $this->assertDatabaseHas('m_classes', [
            'id' => $class->id,
            'class_name' => 'Renamed',
            'grade_level' => 11,
            'homeroom_teacher_id' => $teacher->id,
        ]);
    }

    public function test_update_without_teacher_sets_null(): void
    {
        $class = $this->createClass('C1', $this->createTeacher('T001', 'Teacher One'));

        $this->actingAs($this->admin)->post(route('classes/update'), $this->validData($class, ['homeroom_teacher_id' => '']))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('m_classes', ['id' => $class->id, 'homeroom_teacher_id' => null]);
    }

    public function test_update_rejects_duplicate_code_and_teacher_of_other_class(): void
    {
        $teacher = $this->createTeacher('T001', 'Teacher One');
        $this->createClass('C1', $teacher);
        $class = $this->createClass('C2');

        $this->actingAs($this->admin)->post(route('classes/update'), $this->validData($class, [
            'class_code' => 'C1',
            'homeroom_teacher_id' => $teacher->id,
        ]))->assertSessionHasErrors(['class_code', 'homeroom_teacher_id']);
    }

    public function test_teacher_list_for_edit_enables_own_teacher_and_disables_others(): void
    {
        $own = $this->createTeacher('T001', 'Own Teacher');
        $other = $this->createTeacher('T002', 'Other Teacher');
        $free = $this->createTeacher('T003', 'Free Teacher');
        $class = $this->createClass('C1', $own);
        $this->createClass('C2', $other);

        $html = $this->actingAs($this->admin)
            ->postJson(route('classes/teacher-list'), ['current_class_id' => $class->id])
            ->assertOk()
            ->json('html');

        $this->assertMatchesRegularExpression('/value="'.$own->id.'"[^>]*data-teacher-code="T001"(?:(?!>).)*>/s', $html);
        $this->assertDoesNotMatchRegularExpression('/value="'.$own->id.'"[^>]*disabled/s', $html);
        $this->assertMatchesRegularExpression('/value="'.$other->id.'"[^>]*disabled/s', $html);
        $this->assertStringContainsString('data-email=', $html);
        $this->assertStringContainsString('T003', $html);
    }
}
