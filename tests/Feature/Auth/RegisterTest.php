<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Mail\WelcomeMail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Route /register đang tạm tắt trong routes/web.php
        if (! Route::has('register')) {
            $this->markTestSkipped('Register route is disabled.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ], $overrides);
    }

    public function test_register_page_can_be_rendered(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Create an account');
    }

    public function test_user_can_register_successfully(): void
    {
        $response = $this->post(route('register'), $this->validPayload());

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'john@example.com')->firstOrFail();
        $this->assertSame('John Doe', $user->name);
        $this->assertSame(UserRole::User, $user->role);

        // Password phải được hash, không lưu plain text.
        $this->assertNotSame('secret123', $user->password);
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_user_cannot_register_with_existing_email(): void
    {
        User::factory()->create(['email' => 'john@example.com']);

        $response = $this->from(route('register'))
            ->post(route('register'), $this->validPayload());

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_user_cannot_register_with_too_short_password(): void
    {
        $response = $this->post(route('register'), $this->validPayload([
            'password' => 'abc1',
            'password_confirmation' => 'abc1',
        ]));

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'john@example.com']);
    }

    public function test_user_cannot_register_when_password_confirmation_does_not_match(): void
    {
        $response = $this->post(route('register'), $this->validPayload([
            'password_confirmation' => 'different123',
        ]));

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_user_cannot_make_themselves_admin_when_registering(): void
    {
        $this->post(route('register'), $this->validPayload(['role' => 'admin']));

        $user = User::where('email', 'john@example.com')->firstOrFail();
        $this->assertFalse($user->isAdmin());
    }

    public function test_validation_returns_422_json_for_api_style_requests(): void
    {
        $this->postJson(route('register'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_exactly_one_welcome_email_is_sent_on_register(): void
    {
        Mail::fake();

        $this->post(route('register'), $this->validPayload());

        Mail::assertSent(WelcomeMail::class, 1);
        Mail::assertSent(WelcomeMail::class, fn (WelcomeMail $mail) => $mail->hasTo('john@example.com'));
    }

    public function test_registration_still_succeeds_when_welcome_email_fails(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('550 Too many emails per second'));
        Log::spy();

        $response = $this->post(route('register'), $this->validPayload());

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'john@example.com']);
        Log::shouldHaveReceived('error')->once()->withArgs(fn ($message) => $message === 'Failed to send welcome email');
    }
}
