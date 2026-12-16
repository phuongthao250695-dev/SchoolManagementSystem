<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_cannot_access_protected_page_after_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->post(route('logout'));

        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_guest_cannot_call_logout(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));
    }
}
