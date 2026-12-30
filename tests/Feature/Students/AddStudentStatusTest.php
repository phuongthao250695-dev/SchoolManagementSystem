<?php

namespace Tests\Feature\Students;

use App\Models\MClass;
use App\Models\Student;
use App\Models\StudentClassHistories;
use App\Models\StudentStatusHistories;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddStudentStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-10-15 08:00:00');
        $this->admin = User::factory()->admin()->create();
        $this->student = Student::create(['student_code' => 'S1', 'full_name' => 'Student']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        return $data + ['student_id' => $this->student->id, 'reason' => 'Reason text', 'note' => 'Note text'];
    }

    public function test_edit_screen_shows_the_add_status_popup(): void
    {
        $this->actingAs($this->admin)
            ->post(route('students/edit'), ['id' => $this->student->id])
            ->assertOk()
            ->assertSee('Add Student Status')
            ->assertSee('Temporarily Absent')
            ->assertSee('Graduated');
    }

    public function test_temporarily_absent_saves_the_entered_dates(): void
    {
        $this->actingAs($this->admin)
            ->post(route('students/add-status'), $this->payload([
                'type' => 'temporarily_absent', 'start_date' => '2026-11-01', 'end_date' => '2026-11-10', 'per_page' => 20,
            ]))
            ->assertRedirect(route('students/edit', ['id' => $this->student->id, 'per_page' => 20]))
            ->assertSessionHas('status', 'Student status added successfully.');

        $this->assertDatabaseHas('student_status_histories', [
            'student_id' => $this->student->id, 'type' => 'temporarily_absent',
            'start_date' => '2026-11-01', 'end_date' => '2026-11-10', 'reason' => 'Reason text', 'note' => 'Note text',
        ]);
    }

    public function test_other_types_start_today_without_end_date(): void
    {
        foreach (['suspended', 'withdrawn', 'transferred', 'graduated'] as $type) {
            $student = Student::create(['student_code' => $type, 'full_name' => 'Student']);

            // Ngày gửi kèm bị bỏ qua
            $this->actingAs($this->admin)
                ->post(route('students/add-status'), $this->payload(['student_id' => $student->id, 'type' => $type, 'start_date' => '2020-01-01', 'end_date' => '2020-01-02']))
                ->assertSessionHasNoErrors();

            $this->assertDatabaseHas('student_status_histories', ['type' => $type, 'start_date' => '2026-10-15', 'end_date' => null]);
        }

        $this->assertSame(4, StudentStatusHistories::count());
    }

    public function test_status_is_approved_by_the_logged_in_admin(): void
    {
        $this->actingAs($this->admin)->post(route('students/add-status'), $this->payload(['type' => 'suspended']));

        $this->assertDatabaseHas('student_status_histories', [
            'approved_by' => $this->admin->id, 'approved_at' => '2026-10-15 08:00:00',
        ]);
    }

    public function test_leaving_types_inactivate_the_student_and_close_the_class_history(): void
    {
        $class = MClass::create(['class_code' => 'C1', 'class_name' => '10A1', 'grade_level' => 10, 'school_year' => '2026-2027']);

        foreach (['temporarily_absent' => false, 'suspended' => false, 'withdrawn' => true, 'transferred' => true, 'graduated' => true] as $type => $isLeaving) {
            $student = Student::create(['student_code' => $type, 'full_name' => 'Student', 'class_id' => $class->id]);
            $history = (new StudentClassHistories)->startHistory($student->id, $class);

            $this->actingAs($this->admin)
                ->post(route('students/add-status'), $this->payload([
                    'student_id' => $student->id, 'type' => $type, 'start_date' => '2026-11-01', 'end_date' => '2026-11-10',
                ]))
                ->assertSessionHas('status');

            $this->assertSame($isLeaving ? 1 : 0, (int) $student->fresh()->status, $type);
            $this->assertSame($isLeaving ? '2026-10-15' : null, $history->fresh()->end_date, $type);
        }
    }

    public function test_status_cannot_be_added_to_an_inactive_student(): void
    {
        // Request gửi từ tab mở trước khi student chuyển inactive
        $this->actingAs($this->admin)->post(route('students/add-status'), $this->payload(['type' => 'withdrawn']));

        foreach (['suspended', 'graduated'] as $type) {
            $this->actingAs($this->admin)
                ->post(route('students/add-status'), $this->payload(['type' => $type, 'per_page' => 20]))
                ->assertRedirect(route('students/edit', ['id' => $this->student->id, 'per_page' => 20]))
                ->assertSessionHas('error', 'Unable to add status to an inactive student.');
        }

        $this->assertDatabaseCount('student_status_histories', 1);
    }

    public function test_invalid_input_is_rejected_and_reopens_the_popup(): void
    {
        $editUrl = route('students/edit', ['id' => $this->student->id]);

        $this->actingAs($this->admin)
            ->post(route('students/add-status'), $this->payload(['type' => 'temporarily_absent']))
            ->assertRedirect($editUrl)
            ->assertSessionHasErrors(['start_date', 'end_date'], null, 'studentStatus');

        $this->actingAs($this->admin)
            ->post(route('students/add-status'), $this->payload(['type' => 'temporarily_absent', 'start_date' => '2026-11-10', 'end_date' => '2026-11-01']))
            ->assertSessionHasErrors(['end_date'], null, 'studentStatus');

        $this->actingAs($this->admin)
            ->post(route('students/add-status'), $this->payload(['type' => 'unknown']))
            ->assertSessionHasErrors(['type'], null, 'studentStatus');

        $this->assertDatabaseCount('student_status_histories', 0);

        // Popup hiện lại, giữ giá trị đã nhập
        $this->get($editUrl)->assertSee('Note text');
    }

    public function test_guest_and_normal_user_cannot_add_status(): void
    {
        $data = $this->payload(['type' => 'suspended']);

        $this->post(route('students/add-status'), $data)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post(route('students/add-status'), $data)->assertRedirect();

        $this->assertDatabaseCount('student_status_histories', 0);
    }
}
