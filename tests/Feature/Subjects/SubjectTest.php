<?php

namespace Tests\Feature\Subjects;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-21');
        $this->admin = User::factory()->admin()->create();
        $this->subject = Subject::create(['code' => 'MATH', 'name' => 'Mathematics', 'description' => 'Numbers']);
    }

    // ---- Danh sách và tìm kiếm ----

    public function test_admin_can_search_by_code_name_and_description(): void
    {
        Subject::create(['code' => 'PHY', 'name' => 'Physics', 'description' => 'Forces']);

        $this->actingAs($this->admin)->get(route('subjects'))->assertOk()->assertSee('Mathematics')->assertSee('Physics');

        foreach (['code' => 'PH', 'name' => 'Phys', 'description' => 'Forc'] as $field => $keyword) {
            $response = $this->actingAs($this->admin)
                ->postJson(route('subjects/search'), [$field => $keyword])
                ->assertOk()
                ->assertJson(['success' => true, 'total' => 1]);

            $this->assertStringContainsString('Physics', $response->json('html'));
        }

        // Điều kiện search được giữ lại khi mở lại danh sách
        $this->actingAs($this->admin)->get(route('subjects'))->assertSee('Physics')->assertDontSee('Mathematics');
    }

    public function test_list_is_paginated(): void
    {
        Subject::create(['code' => 'PHY', 'name' => 'Physics']);

        $this->actingAs($this->admin)
            ->get(route('subjects', ['per_page' => 1, 'page' => 2]))
            ->assertOk()
            ->assertSee('Physics')
            ->assertDontSee('Mathematics');
    }

    // ---- Thêm và sửa ----

    public function test_admin_can_create_subject(): void
    {
        $this->actingAs($this->admin)->get(route('subjects/create'))->assertOk();

        $this->actingAs($this->admin)
            ->post(route('subjects/store'), ['code' => 'PHY', 'name' => 'Physics', 'description' => 'Forces'])
            ->assertSessionHas('status', 'Subject created successfully.');

        $this->assertDatabaseHas('subjects', ['code' => 'PHY', 'name' => 'Physics', 'description' => 'Forces', 'del_flg' => 0]);
    }

    public function test_code_is_required_unique_and_limited_to_20_characters(): void
    {
        foreach (['', 'MATH', str_repeat('A', 21)] as $code) {
            $this->actingAs($this->admin)
                ->post(route('subjects/store'), ['code' => $code, 'name' => 'Other'])
                ->assertSessionHasErrors('code');
        }

        $this->assertDatabaseCount('subjects', 1);
    }

    public function test_admin_can_update_subject_keeping_its_code(): void
    {
        $this->actingAs($this->admin)
            ->post(route('subjects/edit'), ['id' => $this->subject->id])
            ->assertOk()
            ->assertSee('Mathematics')
            ->assertDontSee('subjects/delete');

        $this->actingAs($this->admin)
            ->post(route('subjects/update'), ['id' => $this->subject->id, 'code' => 'MATH', 'name' => 'Algebra', 'description' => ''])
            ->assertSessionHas('status', 'Subject updated successfully.');

        $this->assertDatabaseHas('subjects', ['id' => $this->subject->id, 'name' => 'Algebra', 'description' => null]);
    }

    public function test_update_with_duplicate_code_returns_to_edit_screen(): void
    {
        Subject::create(['code' => 'PHY', 'name' => 'Physics']);

        $this->actingAs($this->admin)
            ->post(route('subjects/update'), ['id' => $this->subject->id, 'code' => 'PHY', 'name' => 'Algebra'])
            ->assertRedirect(route('subjects/edit', ['id' => $this->subject->id]))
            ->assertSessionHasErrors(['code' => 'This subject code already exists.']);
    }

    // ---- Xóa ----

    public function test_admin_can_soft_delete_subject(): void
    {
        $this->actingAs($this->admin)
            ->post(route('subjects/delete'), ['id' => $this->subject->id, 'per_page' => 20])
            ->assertRedirect(route('subjects', ['per_page' => 20]))
            ->assertSessionHas('status', 'Subject deleted successfully.');

        $this->assertDatabaseHas('subjects', [
            'id' => $this->subject->id,
            'del_flg' => 1,
            'del_at' => '2026-12-21',
            'del_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->get(route('subjects'))->assertDontSee('Mathematics');

        // Subject đã xóa không sửa / xóa lại được
        $this->actingAs($this->admin)
            ->post(route('subjects/edit'), ['id' => $this->subject->id])
            ->assertSessionHas('error', 'Subject not found.');

        $this->actingAs($this->admin)
            ->post(route('subjects/delete'), ['id' => $this->subject->id])
            ->assertSessionHas('error', 'Subject not found or already deleted.');
    }

    // ---- Authorization: chỉ admin ----

    public function test_guest_and_normal_user_cannot_manage_subjects(): void
    {
        $this->post(route('subjects/delete'), ['id' => $this->subject->id])->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('subjects/delete'), ['id' => $this->subject->id])->assertRedirect();
        $this->actingAs($user)->post(route('subjects/store'), ['code' => 'PHY', 'name' => 'Physics'])->assertRedirect();

        $this->assertDatabaseHas('subjects', ['id' => $this->subject->id, 'del_flg' => 0]);
        $this->assertDatabaseCount('subjects', 1);
    }
}
