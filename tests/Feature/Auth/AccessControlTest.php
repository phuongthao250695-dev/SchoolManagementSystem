<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    // ---- Authentication: bạn là ai? ----

    public function test_guest_is_redirected_to_login_when_accessing_protected_route(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_guest_receives_401_for_json_request_to_protected_route(): void
    {
        $this->getJson(route('dashboard'))->assertUnauthorized();
    }

    public function test_authenticated_user_can_access_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard');
    }

    // ---- Authorization: bạn được làm gì? ----

    public function test_guest_cannot_access_admin_area(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_normal_user_gets_403_on_admin_area(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_can_access_admin_area(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Admin area');
    }
}
