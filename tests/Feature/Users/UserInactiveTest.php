<?php

namespace Tests\Feature\Users;

use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserInactiveTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    private Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->user = User::factory()->create();
        $this->teacher = Teacher::create([
            'user_id' => $this->user->id,
            'teacher_code' => '001',
            'full_name' => $this->user->name,
            'employment_date' => '2026-01-01',
        ]);
    }

    private function createClass(array $overrides = []): int
    {
        return DB::table('m_classes')->insertGetId($overrides + [
            'class_code' => 'C1',
            'class_name' => 'Class 1',
            'grade_level' => 1,
            'homeroom_teacher_id' => null,
            'school_year' => '2026',
            'status' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createTeachingAssignment(int $classId, int $semesterStatus = 0): void
    {
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathematics']);
        $semester = Semester::create([
            'name' => 'S1',
            'school_year' => '2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-01',
        ]);
        DB::table('semesters')->where('id', $semester->id)->update(['status' => $semesterStatus]);

        DB::table('teaching_assignments')->insert([
            'teacher_id' => $this->teacher->id,
            'class_id' => $classId,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function inactive()
    {
        return $this->actingAs($this->admin)->post(route('users/inactive'), ['id' => $this->user->id]);
    }

    public function test_admin_cannot_inactive_own_account(): void
    {
        // Admin cũng đang chủ nhiệm lớp: lỗi tự inactive phải được kiểm tra trước
        $this->teacher->update(['user_id' => $this->admin->id]);
        $this->createClass(['homeroom_teacher_id' => $this->teacher->id]);

        $this->actingAs($this->admin)
            ->post(route('users/inactive'), ['id' => $this->admin->id])
            ->assertRedirect(route('users/edit', ['id' => $this->admin->id]))
            ->assertSessionHas('error', __('custom.user_inactive_self'));

        $this->assertSame(0, (int) $this->admin->fresh()->status);
    }

    public function test_cannot_inactive_homeroom_teacher(): void
    {
        $this->createClass(['homeroom_teacher_id' => $this->teacher->id]);

        $this->inactive()
            ->assertRedirect(route('users/edit', ['id' => $this->user->id]))
            ->assertSessionHas('error', 'This teacher is currently the homeroom teacher of class Class 1 (C1).');

        $this->assertSame(0, (int) $this->user->fresh()->status);
    }

    public function test_cannot_inactive_teacher_with_active_teaching_assignment(): void
    {
        $this->createTeachingAssignment($this->createClass());

        $this->inactive()
            ->assertRedirect(route('users/edit', ['id' => $this->user->id]))
            ->assertSessionHas('error', __('custom.user_inactive_teaching'));

        $this->assertSame(0, (int) $this->user->fresh()->status);
    }

    public function test_inactive_updates_all_related_tables(): void
    {
        // Lớp đã inactive và học kỳ inactive thì không chặn
        $classId = $this->createClass(['homeroom_teacher_id' => $this->teacher->id, 'status' => 1]);
        $this->createTeachingAssignment($classId, 1);

        DB::table('class_teacher_assignments')->insert([
            'class_id' => $classId,
            'teacher_id' => $this->teacher->id,
            'class_code' => 'C1',
            'teacher_code' => '001',
            'teacher_name' => 'T',
            'start_date' => '2026-01-01',
            'status' => 0,
        ]);
        DB::table('teacher_work_histories')->insert([
            'teacher_id' => $this->teacher->id,
            'teacher_code' => '001',
            'position' => 'Teacher',
            'start_date' => '2026-01-01',
        ]);

        $this->inactive()
            ->assertRedirect(route('users'))
            ->assertSessionHas('status', __('custom.user_inactive_success'));

        $today = now()->toDateString();

        $this->assertSame(1, (int) $this->user->fresh()->status);
        $this->assertDatabaseHas('teachers', ['id' => $this->teacher->id, 'status' => 1, 'resignation_date' => $today]);
        $this->assertDatabaseHas('class_teacher_assignments', ['teacher_id' => $this->teacher->id, 'status' => 1, 'end_date' => $today]);
        $this->assertDatabaseHas('teacher_work_histories', [
            'teacher_id' => $this->teacher->id,
            'end_date' => $today,
            'description' => 'User was unactived',
        ]);
    }
}
