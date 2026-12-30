<?php

namespace Tests\Feature\Students;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListStudentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_search_the_student_list(): void
    {
        $admin = User::factory()->admin()->create();
        Student::create(['student_code' => 'S-LIST', 'full_name' => 'Listed Student']);

        $this->actingAs($admin)
            ->get(route('students'))
            ->assertOk()
            ->assertSee('Listed Student')
            ->assertDontSee('Delete Flag');

        $this->actingAs($admin)
            ->postJson(route('students/search'), ['full_name' => 'Listed'])
            ->assertOk()
            ->assertJson(['success' => true, 'total' => 1]);
    }

    public function test_list_filters_by_status_and_greys_inactive_rows(): void
    {
        $admin = User::factory()->admin()->create();
        Student::create(['student_code' => 'S-ON', 'full_name' => 'Studying Student']);
        Student::create(['student_code' => 'S-OFF', 'full_name' => 'Left Student'])->forceFill(['status' => 1])->save();

        $html = $this->actingAs($admin)->get(route('students'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<tr class="table-secondary">'));

        foreach (['0' => ['Studying Student', 'Left Student'], '1' => ['Left Student', 'Studying Student']] as $status => [$shown, $hidden]) {
            $html = $this->actingAs($admin)
                ->postJson(route('students/search'), ['status' => (string) $status])
                ->assertJson(['total' => 1])
                ->json('html');

            $this->assertStringContainsString($shown, $html);
            $this->assertStringNotContainsString($hidden, $html);
        }

        // Điều kiện đã lưu được hiển thị lại trên select
        $this->actingAs($admin)->get(route('students'))->assertSee('<option value="1" selected>Inactive</option>', false);

        $this->actingAs($admin)->postJson(route('students/search'), ['status' => ''])->assertJson(['total' => 2]);
    }
}
