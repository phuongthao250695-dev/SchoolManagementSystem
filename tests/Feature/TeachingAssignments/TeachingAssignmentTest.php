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

class TeachingAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Semester $current;

    private Semester $past;

    private Teacher $teacher;

    private MClass $class10;

    private MClass $class11;

    private Subject $math;

    private Subject $physics;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();

        $this->current = Semester::create([
            'name' => 'Current Term',
            'school_year' => '2026-2027',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
        ]);
        $this->past = Semester::create([
            'name' => 'Past Term',
            'school_year' => '2025-2026',
            'start_date' => now()->subYear()->toDateString(),
            'end_date' => now()->subMonths(6)->toDateString(),
        ]);

        $user = User::factory()->create(['name' => 'Alice Teacher']);
        $this->teacher = Teacher::create(['user_id' => $user->id, 'teacher_code' => '001', 'full_name' => 'Alice Teacher']);
        $user2 = User::factory()->create(['name' => 'Bob Teacher']);
        $teacher2 = Teacher::create(['user_id' => $user2->id, 'teacher_code' => '002', 'full_name' => 'Bob Teacher']);

        $this->class10 = MClass::create(['class_code' => '10A1-2026', 'class_name' => '10A1', 'grade_level' => 10, 'school_year' => '2026-2027']);
        $this->class11 = MClass::create(['class_code' => '11A1-2026', 'class_name' => '11A1', 'grade_level' => 11, 'school_year' => '2026-2027']);
        $this->math = Subject::create(['code' => 'MATH', 'name' => 'Mathematics']);
        $this->physics = Subject::create(['code' => 'PHY', 'name' => 'Physics']);

        $this->assign($this->current, $this->teacher, $this->class10, $this->math);
        $this->assign($this->past, $teacher2, $this->class11, $this->physics);
    }

    private function assign(Semester $semester, Teacher $teacher, MClass $class, Subject $subject, int $delFlg = 0): void
    {
        DB::table('teaching_assignments')->insert([
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'del_flg' => $delFlg,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_default_list_shows_only_current_semester(): void
    {
        $this->actingAs($this->admin)->get(route('teaching-assignments'))
            ->assertOk()
            ->assertSee('Mathematics')
            ->assertSee('10A1-2026')
            ->assertSee('Alice Teacher')
            ->assertDontSee('Physics');
    }

    public function test_search_by_each_condition(): void
    {
        $conditions = [
            ['teacher_id' => $this->teacher->id, 'active_semester_id' => ''],
            ['class_id' => $this->class10->id, 'active_semester_id' => ''],
            ['subject_id' => $this->math->id, 'active_semester_id' => ''],
            ['active_semester_id' => $this->current->id],
            ['grade_level' => 10, 'active_semester_id' => ''],
        ];

        foreach ($conditions as $params) {
            $response = $this->actingAs($this->admin)
                ->postJson(route('teaching-assignments/search'), $params)
                ->assertOk()
                ->assertJson(['success' => true, 'total' => 1]);

            $this->assertStringContainsString('Mathematics', $response->json('html'));
        }

        // Không chọn semester -> thấy cả 2 assignment, và mở lại danh sách không bị ép về semester mặc định
        $this->actingAs($this->admin)->postJson(route('teaching-assignments/search'), ['active_semester_id' => ''])->assertJson(['total' => 2]);
        $this->actingAs($this->admin)->get(route('teaching-assignments'))->assertSee('Mathematics')->assertSee('Physics');
    }

    public function test_deleted_assignment_is_hidden(): void
    {
        $this->assign($this->current, $this->teacher, $this->class11, $this->physics, 1);

        $this->actingAs($this->admin)->postJson(route('teaching-assignments/search'), ['active_semester_id' => ''])->assertJson(['total' => 2]);
    }

    public function test_sort_by_allowed_column(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('teaching-assignments/search'), ['active_semester_id' => '', 'sort' => 'subject_name', 'direction' => 'desc'], ['Accept' => 'application/json'])
            ->assertOk();

        $html = $response->json('html');
        $this->assertLessThan(strpos($html, 'Mathematics'), strpos($html, 'Physics'));
    }

    public function test_option_endpoints(): void
    {
        $this->actingAs($this->admin)->postJson(route('teaching-assignments/teacher-options'), ['keyword' => 'Alice'])
            ->assertOk()->assertJsonPath('results.0.text', 'Alice Teacher')->assertJsonCount(1, 'results');

        // Class có thể search theo class_code, text dạng "class_name (class_code)"
        $this->actingAs($this->admin)->postJson(route('teaching-assignments/class-options'), ['keyword' => '10A1-2026'])
            ->assertOk()->assertJsonPath('results.0.text', '10A1 (10A1-2026)')->assertJsonCount(1, 'results');

        $this->actingAs($this->admin)->postJson(route('teaching-assignments/subject-options'), ['keyword' => 'PHY'])
            ->assertOk()->assertJsonPath('results.0.text', 'Physics')->assertJsonCount(1, 'results');

        // Chỉ semester Active
        $this->past->forceFill(['status' => 1])->save();
        $this->actingAs($this->admin)->postJson(route('teaching-assignments/semester-options'))
            ->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('results.0.id', $this->current->id);
    }

    public function test_guest_and_non_admin_cannot_access(): void
    {
        $this->get(route('teaching-assignments'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('teaching-assignments'))->assertRedirect(route('dashboard'));
    }
}
