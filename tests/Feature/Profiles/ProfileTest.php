<?php

namespace Tests\Feature\Profiles;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();
        Teacher::create([
            'user_id' => $user->id,
            'teacher_code' => '001',
            'full_name' => $user->name,
            'employment_date' => '2020-01-01',
            'subjects' => '["1"]',
        ]);

        return $user;
    }

    public function test_user_sees_profile_without_users_menu(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user)->get(route('profile'))
            ->assertOk()
            ->assertSee('Profile')
            ->assertDontSee('title="User"', false);
    }

    public function test_admin_sees_users_menu(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get(route('profile'))->assertOk()->assertSee('title="User"', false);
    }

    public function test_update_profile_keeps_role_and_teacher_fixed_fields(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user)->post(route('profile/update'), [
            'name' => 'New Name',
            'email' => 'new@example.com',
            'password' => '',
            'gender' => 'female',
            'phone' => '0123456789',
            'address' => 'Hanoi',
            'date_of_birth' => '1995-06-25',
            'role' => 'admin',
            'employment_date' => '1999-01-01',
        ])->assertRedirect(route('profile'))->assertSessionHas('status');

        $user->refresh();
        $teacher = Teacher::where('user_id', $user->id)->first();

        $this->assertSame('New Name', $user->name);
        $this->assertSame('user', $user->role->value);
        $this->assertSame('New Name', $teacher->full_name);
        $this->assertSame('female', $teacher->gender);
        $this->assertSame('001', $teacher->teacher_code);
        $this->assertSame('2020-01-01', substr((string) $teacher->employment_date, 0, 10));
        $this->assertSame('["1"]', $teacher->subjects);
    }
}
