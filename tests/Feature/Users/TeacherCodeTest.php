<?php

namespace Tests\Feature\Users;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TeacherCodeTest extends TestCase
{
    use RefreshDatabase;

    // ---- Sinh mã ----

    public function test_teacher_code_equals_id(): void
    {
        $teacher = $this->insertTeacher();

        $this->assertDatabaseHas('teachers', ['id' => $teacher->id, 'teacher_code' => (string) $teacher->id]);
    }

    public function test_teacher_code_stays_unique_when_ids_have_gaps(): void
    {
        $this->insertTeacher();
        $this->insertTeacher()->delete();

        $teacher = $this->insertTeacher();

        $this->assertSame((string) $teacher->id, $teacher->teacher_code);
        $this->assertSame(Teacher::count(), Teacher::distinct()->count('teacher_code'));
    }

    // ---- Migration thống nhất mã cũ ----

    public function test_migration_syncs_old_codes_in_all_tables(): void
    {
        $teacher = $this->insertTeacher();
        $teacher->update(['teacher_code' => '0099']);
        DB::table('teacher_work_histories')->insert([
            'teacher_id' => $teacher->id,
            'teacher_code' => '0099',
            'position' => 'Teacher',
            'start_date' => '2026-12-01',
        ]);

        (require database_path('migrations/2026_12_29_000000_sync_teacher_code_with_id.php'))->up();

        foreach (['teachers' => 'id', 'teacher_work_histories' => 'teacher_id'] as $table => $column) {
            $this->assertDatabaseHas($table, [$column => $teacher->id, 'teacher_code' => (string) $teacher->id]);
        }
    }

    private function insertTeacher(): Teacher
    {
        return (new Teacher)->insert(User::factory()->create()->id, 'Teacher', []);
    }
}
