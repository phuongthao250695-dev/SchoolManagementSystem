<?php

namespace Tests\Feature\Students;

use App\Models\MClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteStudentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-21');
        $this->admin = User::factory()->admin()->create(['name' => 'Admin Deleter']);

        $class = MClass::create([
            'class_code' => '10A1-2026',
            'class_name' => '10A1',
            'grade_level' => 10,
            'school_year' => '2026',
        ]);

        $this->student = Student::create([
            'student_code' => "CL{$class->id}-10A1-1",
            'full_name' => 'Student',
            'class_id' => $class->id,
        ]);
    }

    public function test_admin_can_soft_delete_student(): void
    {
        $this->actingAs($this->admin)
            ->post(route('students/delete'), ['id' => $this->student->id, 'per_page' => 20])
            ->assertRedirect(route('students', ['per_page' => 20]))
            ->assertSessionHas('status', 'Student deleted successfully.');

        $this->assertDatabaseHas('students', [
            'id' => $this->student->id,
            'del_flg' => 1,
            'del_at' => '2026-12-21',
            'del_by' => $this->admin->id,
        ]);
    }

    // ---- Authorization: chỉ admin được xóa ----

    public function test_normal_user_and_guest_cannot_delete_student(): void
    {
        $this->post(route('students/delete'), ['id' => $this->student->id])->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->post(route('students/delete'), ['id' => $this->student->id])
            ->assertRedirect();

        $this->assertDatabaseHas('students', ['id' => $this->student->id, 'del_flg' => 0, 'del_by' => null]);
    }

    // ---- Student đã xóa ----

    public function test_deleted_student_is_read_only(): void
    {
        $this->actingAs($this->admin)->post(route('students/delete'), ['id' => $this->student->id]);

        $this->actingAs($this->admin)
            ->post(route('students/edit'), ['id' => $this->student->id])
            ->assertOk()
            ->assertSee('<fieldset disabled', false)
            ->assertSee('Deleted At')
            ->assertSee('21/12/2026')
            ->assertSee('Admin Deleter');

        // Gửi thẳng request update / delete cũng bị từ chối
        $this->actingAs($this->admin)
            ->post(route('students/update'), ['id' => $this->student->id, 'full_name' => 'Changed', 'class_id' => $this->student->class_id])
            ->assertSessionHas('error', 'Unable to update student.');

        $this->actingAs($this->admin)
            ->post(route('students/delete'), ['id' => $this->student->id])
            ->assertSessionHas('error', 'Student not found or already deleted.');

        $this->assertSame('Student', $this->student->fresh()->full_name);
    }

    // ---- Khôi phục ----

    public function test_admin_can_restore_student_deleted_within_five_years(): void
    {
        $this->student->forceFill(['del_flg' => 1, 'del_at' => '2021-12-21', 'del_by' => $this->admin->id])->save();

        $this->actingAs($this->admin)
            ->post(route('students/edit'), ['id' => $this->student->id])
            ->assertSee('studentRestoreForm');

        $this->actingAs($this->admin)
            ->post(route('students/restore'), ['id' => $this->student->id, 'per_page' => 20])
            ->assertRedirect(route('students', ['per_page' => 20]))
            ->assertSessionHas('status', 'Student restored successfully.');

        // Giữ nguyên ngày xóa và người xóa
        $this->assertDatabaseHas('students', [
            'id' => $this->student->id,
            'del_flg' => 0,
            'del_at' => '2021-12-21',
            'del_by' => $this->admin->id,
        ]);
    }

    public function test_student_deleted_more_than_five_years_ago_cannot_be_restored(): void
    {
        $this->student->forceFill(['del_flg' => 1, 'del_at' => '2021-12-20', 'del_by' => $this->admin->id])->save();

        $this->actingAs($this->admin)
            ->post(route('students/edit'), ['id' => $this->student->id])
            ->assertDontSee('studentRestoreForm');

        $this->actingAs($this->admin)
            ->post(route('students/restore'), ['id' => $this->student->id])
            ->assertSessionHas('error', 'Unable to restore student.');

        $this->assertDatabaseHas('students', ['id' => $this->student->id, 'del_flg' => 1]);
    }

    public function test_normal_user_and_guest_cannot_restore_student(): void
    {
        $this->student->forceFill(['del_flg' => 1, 'del_at' => '2026-12-01', 'del_by' => $this->admin->id])->save();

        $this->post(route('students/restore'), ['id' => $this->student->id])->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->post(route('students/restore'), ['id' => $this->student->id])
            ->assertRedirect();

        $this->assertDatabaseHas('students', ['id' => $this->student->id, 'del_flg' => 1]);
    }

    public function test_active_student_does_not_show_delete_information(): void
    {
        $this->actingAs($this->admin)
            ->post(route('students/edit'), ['id' => $this->student->id])
            ->assertOk()
            ->assertDontSee('<fieldset disabled', false)
            ->assertDontSee('Deleted At');
    }
}
