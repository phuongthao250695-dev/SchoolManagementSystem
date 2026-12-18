<?php

namespace Tests\Feature\Classes;

use App\Models\MClass;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateMClassTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    /**
     * Tạo teacher gắn với 1 user (status: 0 = active, 1 = inactive).
     */
    private function createTeacher(string $code, string $name, int $status = 0): Teacher
    {
        $user = User::factory()->create(['name' => $name]);
        $user->forceFill(['status' => $status])->save();

        return Teacher::create([
            'user_id' => $user->id,
            'teacher_code' => $code,
            'full_name' => $name,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'class_code' => 'C10A1',
            'class_name' => '10A1',
            'grade_level' => 10,
            'school_year' => '2026-2027',
            'per_page' => 20,
            'sort' => 'class_name',
            'direction' => 'desc',
        ], $overrides);
    }

    // ---- Màn hình create ----

    public function test_admin_can_view_create_page_with_teacher_list(): void
    {
        $this->createTeacher('T001', 'Active Teacher');
        $this->createTeacher('T002', 'Inactive Teacher', 1);

        $this->actingAs($this->admin)
            ->get(route('classes/create', ['per_page' => 20]))
            ->assertOk()
            ->assertSee('Active Teacher')
            ->assertDontSee('Inactive Teacher')
            ->assertSee('name="per_page" value="20"', false);
    }

    public function test_normal_user_cannot_access_create_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('classes/create'))->assertRedirect();
        $this->actingAs($user)->post(route('classes/store'), $this->validData())->assertRedirect();
        $this->assertDatabaseCount('m_classes', 0);
    }

    // ---- Store: không chọn / có chọn giáo viên chủ nhiệm ----

    public function test_store_class_without_homeroom_teacher(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('classes/store'), $this->validData(['homeroom_teacher_id' => '']));

        $response->assertSessionHasNoErrors()
            ->assertSessionMissing('error')
            ->assertSessionHas('status', 'Class created successfully.')
            ->assertRedirect(route('classes', ['per_page' => 20, 'sort' => 'class_name', 'direction' => 'desc']));

        $this->assertDatabaseHas('m_classes', [
            'class_code' => 'C10A1',
            'class_name' => '10A1',
            'grade_level' => 10,
            'school_year' => '2026-2027',
            'homeroom_teacher_id' => null,
        ]);
    }

    public function test_store_class_with_homeroom_teacher(): void
    {
        $teacher = $this->createTeacher('T001', 'Teacher One');

        $response = $this->actingAs($this->admin)
            ->post(route('classes/store'), $this->validData(['homeroom_teacher_id' => $teacher->id]));

        $response->assertSessionHasNoErrors()
            ->assertSessionMissing('error')
            ->assertSessionHas('status', 'Class created successfully.')
            ->assertRedirect(route('classes', ['per_page' => 20, 'sort' => 'class_name', 'direction' => 'desc']));

        $this->assertDatabaseHas('m_classes', [
            'class_code' => 'C10A1',
            'homeroom_teacher_id' => $teacher->id,
        ]);
    }

    public function test_store_fails_when_teacher_already_assigned(): void
    {
        $teacher = $this->createTeacher('T001', 'Teacher One');
        MClass::create([
            'class_code' => 'C11B1',
            'class_name' => '11B1',
            'grade_level' => 11,
            'school_year' => '2026-2027',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $this->actingAs($this->admin)
            ->from(route('classes/create'))
            ->post(route('classes/store'), $this->validData(['homeroom_teacher_id' => $teacher->id]))
            ->assertRedirect(route('classes/create'))
            ->assertSessionHasErrors(['homeroom_teacher_id' => __('custom.homeroom_teacher_assigned')]);

        $this->assertDatabaseCount('m_classes', 1);
    }

    public function test_store_fails_when_teacher_user_is_inactive_or_missing(): void
    {
        $inactive = $this->createTeacher('T002', 'Inactive Teacher', 1);

        foreach ([$inactive->id, 99999] as $teacherId) {
            $this->actingAs($this->admin)
                ->post(route('classes/store'), $this->validData(['homeroom_teacher_id' => $teacherId]))
                ->assertSessionHasErrors(['homeroom_teacher_id' => __('custom.homeroom_teacher_invalid')]);
        }

        $this->assertDatabaseCount('m_classes', 0);
    }

    // ---- Validate các cột ----

    public function test_store_validates_required_fields(): void
    {
        $this->actingAs($this->admin)
            ->post(route('classes/store'), [])
            ->assertSessionHasErrors(['class_code', 'class_name', 'grade_level', 'school_year']);

        $this->assertDatabaseCount('m_classes', 0);
    }

    public function test_store_validates_grade_level_lengths_and_unique_class_code(): void
    {
        MClass::create([
            'class_code' => 'C10A1',
            'class_name' => '10A1',
            'grade_level' => 10,
            'school_year' => '2026-2027',
        ]);

        $this->actingAs($this->admin)
            ->post(route('classes/store'), $this->validData([
                'grade_level' => 9,
                'class_name' => str_repeat('a', 101),
                'school_year' => str_repeat('1', 21),
            ]))
            ->assertSessionHasErrors(['class_code', 'grade_level', 'class_name', 'school_year']);

        $this->assertDatabaseCount('m_classes', 1);
    }

    // ---- AJAX: select2 + danh sách teacher ----

    public function test_teacher_options_search_by_name_or_code_and_only_active(): void
    {
        $this->createTeacher('T001', 'Alice Nguyen');
        $this->createTeacher('T002', 'Bob Tran');
        $this->createTeacher('T003', 'Alice Inactive', 1);

        $this->actingAs($this->admin)
            ->postJson(route('classes/teacher-options'), ['keyword' => 'alice'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.text', 'Alice Nguyen');

        $this->actingAs($this->admin)
            ->postJson(route('classes/teacher-options'), ['keyword' => 'T002'])
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.text', 'Bob Tran');
    }

    public function test_teacher_list_disables_assigned_teacher(): void
    {
        $assigned = $this->createTeacher('T001', 'Assigned Teacher');
        $free = $this->createTeacher('T002', 'Free Teacher');
        MClass::create([
            'class_code' => 'C12C1',
            'class_name' => '12C1',
            'grade_level' => 12,
            'school_year' => '2026-2027',
            'homeroom_teacher_id' => $assigned->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('classes/teacher-list'), ['per_page' => 10])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 2);

        $html = $response->json('html');
        $this->assertStringContainsString('12C1', $html);
        $this->assertMatchesRegularExpression('/value="'.$assigned->id.'"[^>]*disabled/s', $html);
        $this->assertDoesNotMatchRegularExpression('/value="'.$free->id.'"[^>]*disabled/s', $html);

        // Lọc theo teacher được chọn ở select2
        $this->actingAs($this->admin)
            ->postJson(route('classes/teacher-list'), ['teacher_id' => $free->id])
            ->assertJsonPath('total', 1);
    }
}
