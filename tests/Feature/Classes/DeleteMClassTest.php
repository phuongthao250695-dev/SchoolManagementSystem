<?php

namespace Tests\Feature\Classes;

use App\Models\MClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteMClassTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private MClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Deleting Admin']);
        $this->class = MClass::create([
            'class_code' => 'C1',
            'class_name' => '10A1',
            'grade_level' => 10,
            'school_year' => '2024-2025',
        ]);
    }

    private function deleteClass(): void
    {
        (new MClass)->deleteClass($this->class->id, $this->admin->id);
    }

    public function test_admin_can_soft_delete_class(): void
    {
        $this->actingAs($this->admin)
            ->post(route('classes/delete'), ['id' => $this->class->id, 'per_page' => 20])
            ->assertOk()
            ->assertExactJson(['success' => true, 'redirect' => route('classes', ['per_page' => 20])])
            ->assertSessionHas('status');

        $class = $this->class->fresh();
        $this->assertEquals(1, $class->del_flg);
        $this->assertStringStartsWith(now()->toDateString(), (string) $class->del_at);
        $this->assertEquals($this->admin->id, $class->del_by);
    }

    public function test_list_highlights_deleted_class_and_has_message_popup(): void
    {
        $this->deleteClass();

        $this->actingAs($this->admin)->get(route('classes'))
            ->assertOk()
            ->assertSee('row-deleted')
            ->assertSee('id="messagePopup"', false);
    }

    public function test_non_admin_cannot_delete_class(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('classes/delete'), ['id' => $this->class->id])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('m_classes', ['id' => $this->class->id, 'del_flg' => 0]);
    }

    public function test_deleting_twice_keeps_first_delete_information(): void
    {
        $this->deleteClass();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('classes/delete'), ['id' => $this->class->id])
            ->assertOk()
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('m_classes', ['id' => $this->class->id, 'del_by' => $this->admin->id]);
    }

    public function test_edit_page_of_deleted_class_shows_delete_info_and_blocks_update(): void
    {
        $this->deleteClass();

        $this->actingAs($this->admin)->post(route('classes/edit'), ['id' => $this->class->id])
            ->assertOk()
            ->assertSee('Deleted At')
            ->assertSee('Deleting Admin')
            ->assertSee('class="btn btn-primary" disabled', false);

        $this->post(route('classes/update'), [
            'id' => $this->class->id,
            'class_code' => 'C1',
            'class_name' => 'Renamed',
            'grade_level' => 10,
            'school_year' => '2024-2025',
        ])->assertSessionHas('error');

        $this->assertDatabaseHas('m_classes', ['id' => $this->class->id, 'class_name' => '10A1']);
    }

    public function test_class_cannot_be_deleted_until_its_school_year_ends(): void
    {
        $this->class->update(['school_year' => '2026-2027']);

        // Giữa năm học và đúng ngày cuối cùng (31/08/2027): chưa được xóa
        foreach (['2026-12-21', '2027-08-31 23:00:00'] as $date) {
            $this->travelTo($date);

            $this->actingAs($this->admin)
                ->post(route('classes/delete'), ['id' => $this->class->id])
                ->assertOk()
                ->assertExactJson(['success' => false, 'message' => __('custom.class_school_year_active')]);
        }

        $this->assertDatabaseHas('m_classes', ['id' => $this->class->id, 'del_flg' => 0]);

        $this->travelTo('2027-09-01');

        $this->post(route('classes/delete'), ['id' => $this->class->id])->assertJsonPath('success', true);
    }

    public function test_deleted_class_is_not_selectable_for_students(): void
    {
        // class-options chỉ lấy class của 3 năm gần nhất
        $this->class->update(['school_year' => (string) now()->year]);
        $this->deleteClass();

        $this->actingAs($this->admin)->post(route('students/class-options'))
            ->assertOk()
            ->assertJsonCount(0, 'results');

        $this->post(route('students/store'), ['full_name' => 'Student', 'class_id' => $this->class->id])
            ->assertSessionHasErrors('class_id');

        $this->assertSame(0, Student::count());
    }
}
