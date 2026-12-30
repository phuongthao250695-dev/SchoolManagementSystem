<?php

namespace Tests\Feature\Students;

use App\Models\MClass;
use App\Models\Student;
use App\Models\StudentClassHistories;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentClassHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private MClass $class;

    private MClass $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->class = $this->createClass('10A1', '2026-2027');
        $this->other = $this->createClass('11A1', '2027-2028');
    }

    private function createClass(string $name, string $schoolYear): MClass
    {
        return MClass::create([
            'class_code' => $name.'-'.$schoolYear,
            'class_name' => $name,
            'grade_level' => (int) substr($name, 0, 2),
            'school_year' => $schoolYear,
        ]);
    }

    private function storeStudent(): Student
    {
        $this->actingAs($this->admin)
            ->post(route('students/store'), ['full_name' => 'Student', 'class_id' => $this->class->id])
            ->assertSessionHasNoErrors();

        return Student::orderByDesc('id')->firstOrFail();
    }

    private function changeClass(Student $student, MClass $class): void
    {
        $this->actingAs($this->admin)
            ->post(route('students/update'), ['id' => $student->id, 'full_name' => 'Student', 'class_id' => $class->id])
            ->assertSessionHasNoErrors();
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function histories(Student $student): array
    {
        return StudentClassHistories::where('student_id', $student->id)
            ->orderBy('id')
            ->get()
            ->map(fn ($item) => [(int) $item->class_id, $item->start_date, $item->end_date, $item->school_year])
            ->all();
    }

    public function test_creating_a_student_starts_a_class_history(): void
    {
        $this->travelTo('2026-09-05 08:00:00');

        $student = $this->storeStudent();

        $this->assertSame([[$this->class->id, '2026-09-05', null, '2026-2027']], $this->histories($student));
    }

    public function test_changing_class_closes_the_open_history_and_starts_a_new_one(): void
    {
        $this->travelTo('2026-09-05 08:00:00');
        $student = $this->storeStudent();

        $this->travelTo('2027-09-05 08:00:00');
        $this->changeClass($student, $this->other);

        $this->travelTo('2027-10-01 08:00:00');
        $this->changeClass($student, $this->class);

        // Dòng đã đóng ở lần đổi đầu giữ nguyên end_date
        $this->assertSame([
            [$this->class->id, '2026-09-05', '2027-09-05', '2026-2027'],
            [$this->other->id, '2027-09-05', '2027-10-01', '2027-2028'],
            [$this->class->id, '2027-10-01', null, '2026-2027'],
        ], $this->histories($student));
    }

    public function test_updating_without_changing_class_keeps_the_history(): void
    {
        $student = $this->storeStudent();
        $before = $this->histories($student);

        $this->travel(3)->days();
        $this->changeClass($student, $this->class);

        $this->assertSame($before, $this->histories($student));
    }

    // ---- Đồng bộ dữ liệu cũ ----

    public function test_backfill_creates_one_history_from_created_at_and_can_run_twice(): void
    {
        $student = Student::create(['student_code' => 'S1', 'full_name' => 'Old', 'class_id' => $this->class->id]);
        $student->forceFill(['created_at' => '2025-03-10 09:00:00', 'del_flg' => 1])->save();
        $withoutClass = Student::create(['student_code' => 'S2', 'full_name' => 'No class']);

        $migration = require database_path('migrations/2026_12_30_100000_backfill_student_class_histories.php');
        $migration->up();
        $migration->up();

        $this->assertSame([[$this->class->id, '2025-03-10', null, '2026-2027']], $this->histories($student));
        $this->assertSame([], $this->histories($withoutClass));
    }
}
