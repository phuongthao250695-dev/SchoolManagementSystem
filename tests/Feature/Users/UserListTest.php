<?php

namespace Tests\Feature\Users;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserListTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $inactiveUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Admin Active']);
        $this->inactiveUser = User::factory()->create(['name' => 'Zed Inactive']);
        $this->inactiveUser->forceFill(['status' => UserStatus::inactive->value])->save();
    }

    // ---- Danh sách ----

    public function test_list_shows_active_and_inactive_users(): void
    {
        $this->actingAs($this->admin)
            ->get(route('users'))
            ->assertOk()
            ->assertSee('Admin Active')
            ->assertSee('Zed Inactive');
    }

    public function test_edit_button_is_hidden_for_inactive_user(): void
    {
        $this->actingAs($this->admin)
            ->get(route('users'))
            ->assertSee('Edit Admin Active')
            ->assertDontSee('Edit Zed Inactive');
    }

    // ---- Tìm kiếm theo status ----

    public function test_search_filters_by_status(): void
    {
        $cases = [
            '0' => ['Admin Active'],
            '1' => ['Zed Inactive'],
            '' => ['Admin Active', 'Zed Inactive'],
        ];

        foreach ($cases as $status => $names) {
            $response = $this->actingAs($this->admin)
                ->postJson(route('users/search'), ['status' => (string) $status])
                ->assertOk()
                ->assertJson(['success' => true, 'total' => count($names)]);

            foreach ($names as $name) {
                $this->assertStringContainsString($name, $response->json('html'));
            }
        }
    }

    // ---- Sửa ----

    public function test_admin_cannot_open_edit_form_of_inactive_user(): void
    {
        $this->actingAs($this->admin)
            ->post(route('users/edit'), ['id' => $this->inactiveUser->id])
            ->assertRedirect(route('users'))
            ->assertSessionHas('error', 'User not found.');
    }
}
