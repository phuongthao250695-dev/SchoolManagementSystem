<?php

namespace Tests\Feature\Students;

use App\Models\MClass;
use App\Models\Student;
use App\Models\StudentClassHistories;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditStudentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private MClass $class;

    private MClass $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-21');
        $this->admin = User::factory()->admin()->create();
        $this->class = $this->createClass('10A1');
        $this->other = $this->createClass('10A2');
    }

    private function createClass(string $name): MClass
    {
        return MClass::create([
            'class_code' => $name.'-2026',
            'class_name' => $name,
            'grade_level' => 10,
            'school_year' => '2026',
        ]);
    }

    private function createStudent(MClass $class): Student
    {
        $this->actingAs($this->admin)
            ->post(route('students/store'), ['full_name' => 'Student', 'class_id' => $class->id]);

        return Student::orderByDesc('id')->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function validData(Student $student, array $overrides = []): array
    {
        return array_merge([
            'id' => $student->id,
            'full_name' => 'New Name',
            'class_id' => $student->class_id,
            'per_page' => 20,
        ], $overrides);
    }

    // ---- Màn hình edit ----

    public function test_admin_can_view_edit_page(): void
    {
        $student = $this->createStudent($this->class);

        $this->actingAs($this->admin)
            ->post(route('students/edit'), ['id' => $student->id])
            ->assertOk()
            ->assertSee($student->student_code)
            ->assertSee('10A1 (10A1-2026)')
            ->assertSee('id="confirmPopup"', false);
    }

    public function test_edit_redirects_when_student_not_found(): void
    {
        $this->actingAs($this->admin)
            ->get(route('students/edit', ['id' => 999]))
            ->assertRedirect()
            ->assertSessionHas('error', 'Student not found.');
    }

    // ---- Update ----

    public function test_update_keeps_student_code_when_class_is_unchanged(): void
    {
        $student = $this->createStudent($this->class);
        $data = $this->validData($student, [
            'date_of_birth' => '2010-05-20',
            'gender' => 'female',
            'address' => 'Ha Noi',
            'parent_name' => 'Parent',
            'parent_phone' => '0912345678',
            'parent_email' => 'parent@example.com',
        ]);

        $this->actingAs($this->admin)
            ->post(route('students/update'), $data)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Student updated successfully.')
            ->assertRedirect(route('students', ['per_page' => 20]));

        unset($data['per_page']);
        $this->assertDatabaseHas('students', $data + ['student_code' => $student->student_code]);
    }

    public function test_update_regenerates_student_code_when_class_changes(): void
    {
        $first = $this->createStudent($this->class);
        $this->createStudent($this->class);

        $this->actingAs($this->admin)
            ->post(route('students/update'), $this->validData($first, ['class_id' => $this->other->id]))
            ->assertSessionHas('status', 'Student updated successfully.');

        $this->assertSame("CL{$this->other->id}-10A2-1", $first->fresh()->student_code);

        // Lớp cũ còn mã -2 nên student mới nhận -3, không bị trùng
        $this->assertSame("CL{$this->class->id}-10A1-3", $this->createStudent($this->class)->student_code);
        $this->assertSame("CL{$this->other->id}-10A2-2", $this->createStudent($this->other)->student_code);
    }

    public function test_student_code_is_not_reused_after_move_or_delete(): void
    {
        $this->createStudent($this->class);
        $second = $this->createStudent($this->class);

        // Chuyển student mang số lớn nhất sang lớp khác
        $this->actingAs($this->admin)
            ->post(route('students/update'), $this->validData($second, ['class_id' => $this->other->id]));

        $third = $this->createStudent($this->class);
        $this->assertSame("CL{$this->class->id}-10A1-3", $third->student_code);

        // Xóa hẳn khỏi database, phải xóa lịch sử class trước (khóa ngoại restrictOnDelete)
        StudentClassHistories::where('student_id', $third->id)->delete();
        $third->delete();

        $this->assertSame("CL{$this->class->id}-10A1-4", $this->createStudent($this->class)->student_code);
    }

    public function test_migration_backfills_counter_from_existing_codes(): void
    {
        $migration = require database_path('migrations/2026_12_21_071042_add_last_student_no_to_m_classes_table.php');
        $migration->down();

        // Dữ liệu có từ trước khi thêm cột: mã lớn nhất là 5
        foreach ([2, 5] as $number) {
            Student::create([
                'student_code' => "CL{$this->class->id}-10A1-{$number}",
                'full_name' => 'Old',
                'class_id' => $this->class->id,
            ]);
        }

        $migration->up();

        $this->assertDatabaseHas('m_classes', ['id' => $this->class->id, 'last_student_no' => 5]);
        $this->assertDatabaseHas('m_classes', ['id' => $this->other->id, 'last_student_no' => 0]);
        $this->assertSame("CL{$this->class->id}-10A1-6", $this->createStudent($this->class)->student_code);
    }

    public function test_update_validates_input_and_returns_to_edit_page(): void
    {
        $student = $this->createStudent($this->class);

        $this->actingAs($this->admin)
            ->post(route('students/update'), $this->validData($student, ['full_name' => '', 'class_id' => 999]))
            ->assertRedirect(route('students/edit', ['id' => $student->id, 'per_page' => 20]))
            ->assertSessionHasErrors(['full_name', 'class_id']);

        $this->assertSame('Student', $student->fresh()->full_name);
    }

    public function test_normal_user_cannot_update_student(): void
    {
        $student = $this->createStudent($this->class);

        $this->actingAs(User::factory()->create())
            ->post(route('students/update'), $this->validData($student))
            ->assertRedirect();

        $this->assertSame('Student', $student->fresh()->full_name);
    }
}
