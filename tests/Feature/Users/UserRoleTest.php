<?php

namespace Tests\Feature\Users;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->admin = User::factory()->admin()->create();
    }

    /**
     * Các field teacher mà form luôn gửi lên (ô để trống gửi chuỗi rỗng).
     *
     * @return array<string, string>
     */
    private function teacherFields(): array
    {
        return [
            'employment_date' => '2026-12-01',
            'date_of_birth' => '',
            'gender' => '',
            'phone' => '',
            'address' => '',
        ];
    }

    public function test_store_saves_selected_role(): void
    {
        $this->actingAs($this->admin)->post(route('users/store'), [
            'name' => 'New Admin',
            'email' => 'new.admin@example.com',
            'role' => UserRole::Admin->value,
            ...$this->teacherFields(),
            'position' => array_key_first(__('custom.positions')),
        ])->assertRedirect(route('users'))->assertSessionHas('status');

        $this->assertDatabaseHas('users', ['email' => 'new.admin@example.com', 'role' => 'admin']);
    }

    public function test_store_rejects_invalid_role(): void
    {
        foreach (['abc', ['admin']] as $role) {
            $this->actingAs($this->admin)->post(route('users/store'), [
                'name' => 'Bad Role',
                'email' => 'bad.role@example.com',
                'role' => $role,
                ...$this->teacherFields(),
                'position' => array_key_first(__('custom.positions')),
            ])->assertSessionHasErrors('role');
        }

        $this->assertDatabaseMissing('users', ['email' => 'bad.role@example.com']);
    }

    public function test_insert_returns_false_for_invalid_role(): void
    {
        $this->assertFalse((new User)->insert(['role' => 'abc']));
    }

    public function test_update_saves_role_and_keeps_status(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->post(route('users/update'), [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => UserRole::Admin->value,
            ...$this->teacherFields(),
        ])->assertRedirect(route('users'))->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'admin',
            'status' => UserStatus::active->value,
        ]);
    }

    public function test_edit_form_has_no_account_status_field(): void
    {
        $this->actingAs($this->admin)
            ->post(route('users/edit'), ['id' => $this->admin->id])
            ->assertOk()
            ->assertDontSee('name="status"', false);
    }
}
