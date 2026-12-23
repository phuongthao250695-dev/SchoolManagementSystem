<?php

namespace Tests\Feature\Users;

use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class UserSubjectsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Subject $math;

    private Subject $physics;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake();
        $this->admin = User::factory()->admin()->create();
        $this->math = Subject::create(['code' => 'MATH', 'name' => 'Mathematics']);
        $this->physics = Subject::create(['code' => 'PHY', 'name' => 'Physics']);
    }

    /**
     * @return array<string, mixed>
     */
    private function storePayload(array $subjects): array
    {
        return [
            'name' => 'Teacher A',
            'email' => 'teacher.a@example.com',
            'role' => 'user',
            'employment_date' => '2026-12-22',
            // Form luôn gửi đủ các ô, ô trống là chuỗi rỗng
            'date_of_birth' => '',
            'gender' => '',
            'address' => '',
            'phone' => '',
            'subjects' => $subjects,
            // position bắt buộc (key của custom.positions)
            'position' => 'teacher',
            'description' => 'Initial position',
        ];
    }

    public function test_create_page_hides_teacher_code_and_lists_only_active_subjects(): void
    {
        $deleted = Subject::create(['code' => 'DEL', 'name' => 'Deleted subject']);
        $deleted->forceFill(['del_flg' => 1])->save();

        $this->actingAs($this->admin)->get(route('users/create'))
            ->assertOk()
            ->assertDontSee('Teacher Code')
            ->assertSee('Mathematics')
            ->assertSee('data-search="mathematics math"', false)
            ->assertDontSee('Deleted subject');
    }

    public function test_store_saves_subjects_as_json_string(): void
    {
        $this->actingAs($this->admin)
            ->post(route('users/store'), $this->storePayload([(string) $this->math->id, (string) $this->physics->id]))
            ->assertRedirect(route('users'));

        $this->assertSame('["1","2"]', Teacher::first()->subjects);
    }

    public function test_store_rejects_unknown_subject(): void
    {
        $this->actingAs($this->admin)
            ->post(route('users/store'), $this->storePayload(['999']))
            ->assertSessionHasErrors('subjects.0');
    }

    public function test_edit_shows_selected_subjects_and_update_saves_them(): void
    {
        $user = User::factory()->create();
        Teacher::create([
            'user_id' => $user->id,
            'teacher_code' => '001',
            'full_name' => $user->name,
            'employment_date' => '2026-01-01',
            'subjects' => '["1"]',
        ]);

        $this->actingAs($this->admin)->get(route('users/edit', ['id' => $user->id]))
            ->assertOk()
            ->assertSee('<input type="hidden" name="subjects[]" value="1">', false);

        $this->actingAs($this->admin)->post(route('users/update'), [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'status' => 0,
            'employment_date' => '2026-01-01',
            'subjects' => ['2'],
        ])->assertRedirect(route('users'));

        $this->assertSame('["2"]', Teacher::first()->subjects);
    }
}
