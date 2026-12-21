<?php

namespace Tests\Feature\Students;

use App\Models\MClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateStudentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-21');
        $this->admin = User::factory()->admin()->create();
    }

    private function createClass(string $name, int $year): MClass
    {
        return MClass::create([
            'class_code' => $name.'-'.$year,
            'class_name' => $name,
            'grade_level' => 10,
            'school_year' => (string) $year,
        ]);
    }

    // ---- Màn hình create ----

    public function test_admin_can_view_create_page(): void
    {
        $this->actingAs($this->admin)
            ->get(route('students/create', ['per_page' => 20]))
            ->assertOk()
            ->assertSee('Student Information')
            ->assertSee('maxlength="11"', false)
            ->assertSee('name="per_page" value="20"', false);
    }

    public function test_normal_user_cannot_create_student(): void
    {
        $class = $this->createClass('10A1', 2026);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('students/create'))->assertRedirect();
        $this->actingAs($user)->post(route('students/store'), ['full_name' => 'A', 'class_id' => $class->id])->assertRedirect();
        $this->assertDatabaseCount('students', 0);
    }

    // ---- Select2 class ----

    public function test_class_options_limited_to_three_years_and_searchable(): void
    {
        $this->createClass('10A1', 2026);
        $this->createClass('11B1', 2024);
        $this->createClass('12C1', 2023);

        $this->actingAs($this->admin)
            ->postJson(route('students/class-options'))
            ->assertJsonCount(2, 'results')
            ->assertJsonPath('results.0.text', '10A1 (10A1-2026)');

        $this->actingAs($this->admin)
            ->postJson(route('students/class-options'), ['keyword' => '11B1-2024'])
            ->assertJsonCount(1, 'results');
    }

    // ---- Store ----

    public function test_store_generates_student_code_per_class(): void
    {
        $first = $this->createClass('10A1', 2026);
        $second = $this->createClass('10A2', 2026);

        foreach ([$second, $second, $first] as $class) {
            $this->actingAs($this->admin)
                ->post(route('students/store'), ['full_name' => 'Student', 'class_id' => $class->id, 'per_page' => 20])
                ->assertSessionHasNoErrors()
                ->assertSessionHas('status', 'Student created successfully.')
                ->assertRedirect(route('students', ['per_page' => 20]));
        }

        $this->assertSame(
            ["CL{$second->id}-10A2-1", "CL{$second->id}-10A2-2", "CL{$first->id}-10A1-1"],
            Student::orderBy('id')->pluck('student_code')->all()
        );
    }

    public function test_store_does_not_reuse_code_after_student_changes_class(): void
    {
        $class = $this->createClass('10A1', 2026);
        $other = $this->createClass('10A2', 2026);
        $data = ['full_name' => 'Student', 'class_id' => $class->id];

        $this->actingAs($this->admin)->post(route('students/store'), $data);
        $this->actingAs($this->admin)->post(route('students/store'), $data);

        // Chưa có chức năng Edit nên chuyển lớp trực tiếp trong database
        $moved = Student::orderBy('id')->first();
        $moved->update(['class_id' => $other->id]);

        $this->actingAs($this->admin)
            ->post(route('students/store'), $data)
            ->assertSessionHas('status', 'Student created successfully.');

        // Lớp nhận student chuyển đến vẫn đánh số từ 1 theo mã của chính lớp đó
        $this->actingAs($this->admin)
            ->post(route('students/store'), ['full_name' => 'Student', 'class_id' => $other->id])
            ->assertSessionHas('status', 'Student created successfully.');

        $this->assertSame(
            ["CL{$class->id}-10A1-1", "CL{$class->id}-10A1-2", "CL{$class->id}-10A1-3", "CL{$other->id}-10A2-1"],
            Student::orderBy('id')->pluck('student_code')->all()
        );
    }

    public function test_store_saves_all_fields(): void
    {
        $data = [
            'full_name' => 'Nguyen Van A',
            'date_of_birth' => '2010-05-20',
            'gender' => 'male',
            'address' => 'Ha Noi',
            'parent_name' => 'Nguyen Van B',
            'parent_phone' => '0912345678',
            'parent_email' => 'parent@example.com',
            'class_id' => $this->createClass('10A1', 2026)->id,
        ];

        $this->actingAs($this->admin)->post(route('students/store'), $data)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', $data);
    }

    public function test_store_validates_input(): void
    {
        $this->actingAs($this->admin)
            ->post(route('students/store'), [])
            ->assertSessionHasErrors(['full_name', 'class_id']);

        $this->actingAs($this->admin)
            ->post(route('students/store'), [
                'full_name' => 'A',
                'class_id' => 999,
                'gender' => 'x',
                'parent_phone' => '123456789012',
                'parent_email' => 'abc',
            ])
            ->assertSessionHasErrors(['class_id', 'gender', 'parent_phone', 'parent_email']);

        $this->assertDatabaseCount('students', 0);
    }
}
