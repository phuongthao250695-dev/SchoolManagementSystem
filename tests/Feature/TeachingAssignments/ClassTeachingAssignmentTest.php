<?php

namespace Tests\Feature\TeachingAssignments;

use App\Models\MClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassTeachingAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Semester $semester;

    private MClass $class;

    private Subject $math;

    private Subject $physics;

    private Teacher $mathTeacher;

    private Teacher $otherMathTeacher;

    private Teacher $physicsTeacher;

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
        $this->class = MClass::create(['class_code' => '10A1-2026', 'class_name' => '10A1', 'grade_level' => 10, 'school_year' => '2026-2027']);
        $this->math = Subject::create(['code' => 'MATH', 'name' => 'Mathematics']);
        $this->physics = Subject::create(['code' => 'PHY', 'name' => 'Physics']);

        $this->mathTeacher = $this->makeTeacher('Alice Math', '001', [$this->math->id]);
        $this->otherMathTeacher = $this->makeTeacher('Bob Math', '002', [$this->math->id, $this->physics->id]);
        $this->physicsTeacher = $this->makeTeacher('Carol Physics', '003', [$this->physics->id]);
    }

    /**
     * @param  array<int, int>  $subjectIds
     */
    private function makeTeacher(string $name, string $code, array $subjectIds, int $status = 0): Teacher
    {
        $user = User::factory()->create(['name' => $name]);
        $user->forceFill(['status' => $status])->save();

        return Teacher::create([
            'user_id' => $user->id,
            'teacher_code' => $code,
            'full_name' => $name,
            'subjects' => (new Teacher)->encodeSubjects($subjectIds),
        ]);
    }

    private function assign(Subject $subject, Teacher $teacher, ?Semester $semester = null): TeachingAssignment
    {
        return TeachingAssignment::create([
            'teacher_id' => $teacher->id,
            'class_id' => $this->class->id,
            'subject_id' => $subject->id,
            'semester_id' => ($semester ?? $this->semester)->id,
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function payload(array $override = []): array
    {
        return $override + [
            'class_id' => $this->class->id,
            'semester_id' => $this->semester->id,
            'subject_id' => $this->math->id,
            'teacher_id' => $this->mathTeacher->id,
        ];
    }

    // ---- Màn hình edit ----

    public function test_edit_page_shows_class_info_and_assignments_of_the_semester(): void
    {
        $this->assign($this->math, $this->mathTeacher);
        $oldSemester = Semester::create([
            'name' => 'Old Term',
            'school_year' => '2025-2026',
            'start_date' => now()->subYear()->toDateString(),
            'end_date' => now()->subMonths(6)->toDateString(),
        ]);
        $this->assign($this->physics, $this->physicsTeacher, $oldSemester);

        $this->actingAs($this->admin)
            ->post(route('teaching-assignments/edit'), ['class_id' => $this->class->id, 'semester_id' => $this->semester->id])
            ->assertOk()
            ->assertSee('10A1-2026')
            ->assertSee('Add Assignment')
            ->assertSee('Mathematics')
            ->assertSee('Alice Math')
            ->assertDontSee('Physics');
    }

    public function test_edit_page_redirects_when_class_not_found(): void
    {
        $this->actingAs($this->admin)
            ->post(route('teaching-assignments/edit'), ['class_id' => 9999, 'semester_id' => $this->semester->id])
            ->assertRedirect(route('classes'))
            ->assertSessionHas('error', 'Class not found.');
    }

    public function test_edit_page_requires_class_id_and_semester_id(): void
    {
        $this->actingAs($this->admin)
            ->post(route('teaching-assignments/edit'), [])
            ->assertSessionHasErrors(['class_id', 'semester_id']);
    }

    public function test_class_edit_page_links_to_change_assignments_with_current_semester(): void
    {
        $this->actingAs($this->admin)
            ->post(route('classes/edit'), ['id' => $this->class->id])
            ->assertOk()
            ->assertSee('id="assignmentChangeForm"', false)
            ->assertSee('name="semester_id" value="'.$this->semester->id.'"', false);
    }

    // ---- Option teacher theo subject ----

    public function test_teacher_options_only_contain_active_teachers_of_the_subject(): void
    {
        $this->makeTeacher('Inactive Math', '004', [$this->math->id], 1);

        $this->actingAs($this->admin)
            ->postJson(route('teaching-assignments/teacher-options-by-subject'), ['subject_id' => $this->math->id])
            ->assertOk()
            ->assertJsonCount(2, 'results')
            ->assertJsonFragment(['text' => 'Alice Math'])
            ->assertJsonFragment(['text' => 'Bob Math'])
            ->assertJsonMissing(['text' => 'Carol Physics'])
            ->assertJsonMissing(['text' => 'Inactive Math']);
    }

    public function test_teacher_options_are_empty_without_subject(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('teaching-assignments/teacher-options-by-subject'))
            ->assertOk()
            ->assertJson(['success' => true, 'results' => []]);
    }

    public function test_teacher_options_do_not_match_subject_id_by_prefix(): void
    {
        // subject id 1 không được khớp teacher dạy subject id 12 (chuỗi JSON ["12"])
        $teacher = $this->makeTeacher('Twelve', '005', [$this->math->id.'2']);

        $this->actingAs($this->admin)
            ->postJson(route('teaching-assignments/teacher-options-by-subject'), ['subject_id' => $this->math->id])
            ->assertJsonMissing(['id' => $teacher->id]);
    }

    // ---- Add ----

    public function test_admin_can_add_assignment_and_gets_updated_list(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('teaching-assignments/store-by-class'), $this->payload())
            ->assertOk()
            ->assertJson(['success' => true, 'total' => 1])
            ->assertJsonPath('html', fn (string $html) => str_contains($html, 'Mathematics') && str_contains($html, 'Alice Math'));

        $this->assertDatabaseHas('teaching_assignments', [
            'class_id' => $this->class->id,
            'subject_id' => $this->math->id,
            'teacher_id' => $this->mathTeacher->id,
            'semester_id' => $this->semester->id,
        ]);
    }

    public function test_add_rejects_subject_already_assigned_to_the_class(): void
    {
        $this->assign($this->math, $this->mathTeacher);

        $this->actingAs($this->admin)
            ->postJson(route('teaching-assignments/store-by-class'), $this->payload(['teacher_id' => $this->otherMathTeacher->id]))
            ->assertStatus(422)
            ->assertJson(['success' => false, 'message' => 'This subject has already been assigned to this class.']);

        $this->assertSame(1, TeachingAssignment::count());
    }

    public function test_add_rejects_teacher_who_does_not_teach_the_subject(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('teaching-assignments/store-by-class'), $this->payload(['teacher_id' => $this->physicsTeacher->id]))
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertSame(0, TeachingAssignment::count());
    }

    public function test_add_validates_required_fields(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('teaching-assignments/store-by-class'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['class_id', 'teacher_id', 'subject_id', 'semester_id']);
    }

    // ---- Edit (đổi giáo viên) ----

    public function test_admin_can_change_teacher_of_an_assignment(): void
    {
        $assignment = $this->assign($this->math, $this->mathTeacher);

        $this->actingAs($this->admin)
            ->postJson(route('teaching-assignments/update-by-class'), [
                'id' => $assignment->id,
                'class_id' => $this->class->id,
                'semester_id' => $this->semester->id,
                'teacher_id' => $this->otherMathTeacher->id,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'total' => 1])
            ->assertJsonPath('html', fn (string $html) => str_contains($html, 'Bob Math'));

        $this->assertSame($this->otherMathTeacher->id, $assignment->fresh()->teacher_id);
        $this->assertSame($this->math->id, $assignment->fresh()->subject_id);
    }

    public function test_edit_rejects_teacher_who_does_not_teach_the_subject(): void
    {
        $assignment = $this->assign($this->math, $this->mathTeacher);

        $this->actingAs($this->admin)
            ->postJson(route('teaching-assignments/update-by-class'), [
                'id' => $assignment->id,
                'class_id' => $this->class->id,
                'semester_id' => $this->semester->id,
                'teacher_id' => $this->physicsTeacher->id,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertSame($this->mathTeacher->id, $assignment->fresh()->teacher_id);
    }

    public function test_edit_rejects_assignment_of_another_class(): void
    {
        $assignment = $this->assign($this->math, $this->mathTeacher);
        $otherClass = MClass::create(['class_code' => '10A2-2026', 'class_name' => '10A2', 'grade_level' => 10, 'school_year' => '2026-2027']);

        $this->actingAs($this->admin)
            ->postJson(route('teaching-assignments/update-by-class'), [
                'id' => $assignment->id,
                'class_id' => $otherClass->id,
                'semester_id' => $this->semester->id,
                'teacher_id' => $this->otherMathTeacher->id,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false, 'message' => 'Unable to update teaching assignment.']);

        $this->assertSame($this->mathTeacher->id, $assignment->fresh()->teacher_id);
    }

    public function test_non_admin_cannot_use_class_assignment_routes(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('teaching-assignments/store-by-class'), $this->payload())
            ->assertRedirect(route('dashboard'));

        $this->assertSame(0, TeachingAssignment::count());
    }
}
