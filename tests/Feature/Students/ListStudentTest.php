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
}
