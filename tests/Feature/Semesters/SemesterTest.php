<?php

namespace Tests\Feature\Semesters;

use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SemesterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Semester $semester;

    private array $data = [
        'name' => 'Semester 1',
        'school_year' => '2026-2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-15',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->semester = Semester::create($this->data);
    }

    // ---- Danh sách và tìm kiếm ----

    public function test_admin_can_search_by_each_condition(): void
    {
        $other = Semester::create([
            'name' => 'Summer Term',
            'school_year' => '2027-2028',
            'start_date' => '2027-06-01',
            'end_date' => '2027-08-01',
        ]);
        $other->forceFill(['status' => 1])->save();

        // Mặc định chỉ hiển thị semester Active
        $this->actingAs($this->admin)->get(route('semesters'))->assertOk()->assertSee('Semester 1')->assertDontSee('Summer Term');

        $conditions = [
            'name' => 'Summer',
            'school_year' => '2027-2028',
            'start_date' => '2027-06-01',
            'end_date' => '2027-08-01',
            'status' => '1',
        ];

        foreach ($conditions as $field => $value) {
            $response = $this->actingAs($this->admin)
                ->postJson(route('semesters/search'), [$field => $value])
                ->assertOk()
                ->assertJson(['success' => true, 'total' => 1]);

            $this->assertStringContainsString('Summer Term', $response->json('html'));
        }

        // status = 0 (Active) vẫn phải được áp dụng làm điều kiện lọc
        $response = $this->actingAs($this->admin)->postJson(route('semesters/search'), ['status' => '0'])->assertJson(['total' => 1]);
        $this->assertStringNotContainsString('Summer Term', $response->json('html'));

        // Mở lại danh sách vẫn giữ điều kiện đã search
        $this->actingAs($this->admin)->get(route('semesters', ['sort' => 'start_date', 'direction' => 'desc']))
            ->assertOk()
            ->assertDontSee('Summer Term');

        // Đã chọn All statuses thì mở lại không bị ép về Active
        $this->actingAs($this->admin)->postJson(route('semesters/search'), ['status' => ''])->assertJson(['total' => 2]);
        $this->actingAs($this->admin)->get(route('semesters'))->assertSee('Semester 1')->assertSee('Summer Term');
    }

    // ---- Thêm và sửa ----

    public function test_admin_can_create_semester_with_active_status(): void
    {
        $this->actingAs($this->admin)->get(route('semesters/create'))->assertOk();

        $this->actingAs($this->admin)
            ->post(route('semesters/store'), ['name' => 'Semester 2', 'status' => 1] + $this->data)
            ->assertRedirect(route('semesters', ['per_page' => 10]));

        $this->assertDatabaseHas('semesters', ['name' => 'Semester 2', 'start_date' => '2026-09-01', 'status' => 0]);
    }

    public function test_start_date_cannot_be_after_end_date(): void
    {
        $invalid = ['start_date' => '2027-02-01'] + $this->data;

        $this->actingAs($this->admin)->post(route('semesters/store'), $invalid)->assertSessionHasErrors('end_date');
        $this->actingAs($this->admin)
            ->post(route('semesters/update'), ['id' => $this->semester->id] + $invalid)
            ->assertSessionHasErrors('end_date');

        // Cùng một ngày thì hợp lệ
        $this->actingAs($this->admin)
            ->post(route('semesters/store'), ['start_date' => '2027-01-15'] + $this->data)
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_edit_semester(): void
    {
        $this->actingAs($this->admin)
            ->post(route('semesters/edit'), ['id' => $this->semester->id])
            ->assertOk()
            ->assertSee('2026-09-01');

        $this->actingAs($this->admin)
            ->post(route('semesters/update'), ['id' => $this->semester->id, 'name' => 'Renamed'] + $this->data)
            ->assertSessionHas('status');

        $this->assertDatabaseHas('semesters', ['id' => $this->semester->id, 'name' => 'Renamed', 'status' => 0]);
    }

    // ---- Inactive ----

    public function test_admin_can_inactive_semester_once(): void
    {
        $this->actingAs($this->admin)->get(route('semesters'))->assertSee('data-confirm-title="Inactive Semester"', false);

        $this->actingAs($this->admin)
            ->post(route('semesters/inactive'), ['id' => $this->semester->id])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('semesters', ['id' => $this->semester->id, 'status' => 1]);

        // Đã Inactive thì không còn nút và không thực hiện lại được
        $this->actingAs($this->admin)->get(route('semesters'))->assertDontSee('data-confirm-title="Inactive Semester"', false);
        $this->actingAs($this->admin)
            ->post(route('semesters/inactive'), ['id' => $this->semester->id])
            ->assertSessionHas('error');
    }

    // ---- Authorization ----

    public function test_non_admin_cannot_access_semesters(): void
    {
        $this->actingAs(User::factory()->create())->get(route('semesters'))->assertRedirect(route('dashboard'));
    }
}
