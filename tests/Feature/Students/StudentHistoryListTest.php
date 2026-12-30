<?php

namespace Tests\Feature\Students;

use App\Models\MClass;
use App\Models\Student;
use App\Models\StudentClassHistories;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentHistoryListTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-10-15 08:00:00');
        $this->admin = User::factory()->admin()->create(['name' => 'Approver Admin']);
        $class = MClass::create(['class_code' => 'C1', 'class_name' => 'History Class', 'grade_level' => 10, 'school_year' => '2026-2027']);
        $this->student = Student::create(['student_code' => 'S1', 'full_name' => 'Student', 'class_id' => $class->id]);
        (new StudentClassHistories)->startHistory($this->student->id, $class);
    }

    private function editScreen()
    {
        return $this->actingAs($this->admin)->post(route('students/edit'), ['id' => $this->student->id])->assertOk();
    }

    private function addStatus(string $type)
    {
        return $this->actingAs($this->admin)->post(route('students/add-status'), [
            'student_id' => $this->student->id, 'type' => $type, 'reason' => 'Moved away', 'note' => 'History note',
        ]);
    }

    public function test_edit_screen_lists_class_and_status_histories(): void
    {
        $this->editScreen()->assertSee('History Class')->assertSee('15/10/2026')->assertSee('No status history.');

        $this->addStatus('suspended');

        $this->editScreen()
            ->assertSeeInOrder(['Status History', 'Suspended', 'Moved away', 'History note', 'Approver Admin', '15/10/2026'])
            ->assertSee('id="studentEditForm"', false)
            ->assertSee('btnAddStudentStatus');
    }

    public function test_inactive_student_is_shown_as_text_only(): void
    {
        $this->addStatus('withdrawn');

        $this->editScreen()
            ->assertSeeInOrder(['Student Information', 'S1', 'History Class', 'Inactive', 'Class History', 'Status History', 'Withdrawn'])
            ->assertDontSee('id="studentEditForm"', false)
            ->assertDontSee('name="full_name"', false)
            ->assertDontSee('btnAddStudentStatus')
            ->assertDontSee('btnSaveStudent')
            ->assertDontSee('studentStatusPopup');
    }
}
