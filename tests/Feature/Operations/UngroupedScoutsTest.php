<?php

namespace Tests\Feature\Operations;

use App\Enums\StudentStatus;
use App\Models\AnnualFee;
use App\Models\AnnualFeeYear;
use App\Models\Group;
use App\Models\Student;
use App\Services\GroupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UngroupedScoutsTest extends TestCase
{
    use RefreshDatabase;

    public function test_removing_a_scout_from_their_group_does_not_deactivate_them(): void
    {
        $admin = $this->admin();
        $group = Group::factory()->create();
        $scout = Student::factory()->create();
        $group->members()->attach($scout->id);

        app(GroupService::class)->syncMembership($group, [], [$admin->id], [], $admin);

        $this->assertSame(StudentStatus::Active, $scout->fresh()->status);
    }

    public function test_admin_sees_ungrouped_active_scouts_and_makes_chosen_ones_inactive(): void
    {
        $admin = $this->admin();
        $grouped = Student::factory()->create(['name' => 'Grouped Scout']);
        $loose = Student::factory()->create(['name' => 'Loose Scout']);
        $kept = Student::factory()->create(['name' => 'Kept Scout']);
        Group::factory()->create()->members()->attach($grouped->id);

        $notice = preg_match('#<details[^>]*ungrouped-notice.*?</details>#s', $this->actingAs($admin)->get('/students')->getContent(), $found) ? $found[0] : '';
        $this->assertStringContainsString('Loose Scout', $notice);
        $this->assertStringNotContainsString('Grouped Scout', $notice);
        $this->actingAs($admin)->get('/students?status=active')->assertDontSee('ungrouped-notice', false);

        $this->actingAs($admin)->post('/students/deactivate-ungrouped', ['students' => [$loose->id, $grouped->id]])
            ->assertSessionHas('success', '1 scout(s) made inactive.');

        $this->assertSame(StudentStatus::Inactive, $loose->fresh()->status);
        $this->assertSame('Not in any group', $loose->fresh()->status_reason);
        $this->assertSame(StudentStatus::Active, $grouped->fresh()->status);
        $this->assertSame(StudentStatus::Active, $kept->fresh()->status);
    }

    public function test_leader_cannot_deactivate_ungrouped_scouts(): void
    {
        $scout = Student::factory()->create();

        $this->actingAs($this->leader())->post('/students/deactivate-ungrouped', ['students' => [$scout->id]])->assertForbidden();
    }

    public function test_annual_fee_page_has_one_notice_per_year_and_none_on_the_home_page(): void
    {
        $admin = $this->admin();
        $y25 = AnnualFeeYear::query()->create(['year' => 2025, 'amount' => '90.00', 'status' => 'Active']);
        AnnualFeeYear::query()->create(['year' => 2026, 'amount' => '100.00', 'status' => 'Active']);
        $missing = Student::factory()->create(['name' => 'Missing Invoice']);
        $both = Student::factory()->create(['name' => 'Billed 2025']);
        AnnualFee::query()->create(['annual_fee_year_id' => $y25->id, 'student_id' => $both->id, 'person_type' => 'Student', 'amount' => '90.00', 'paid_amount' => '0.00', 'outstanding_amount' => '90.00', 'status' => 'Pending']);

        $this->actingAs($admin)->get('/dashboard')->assertDontSee('uninvoiced-notice', false);

        $page = $this->actingAs($admin)->get('/annual-fees');
        $page->assertSee('data-year="2025"', false)->assertSee('data-year="2026"', false)->assertSee('Missing Invoice');
        $this->assertSame(2, substr_count($page->getContent(), 'data-testid="uninvoiced-notice"'));

        $this->actingAs($admin)->post("/annual-fees/years/{$y25->uuid}/generate", ['people' => ['s'.$missing->id]])->assertSessionHas('success');

        $this->actingAs($admin)->get('/annual-fees')->assertDontSee('data-year="2025"', false)->assertSee('data-year="2026"', false);
    }

    public function test_leader_does_not_see_the_invoice_notice(): void
    {
        AnnualFeeYear::query()->create(['year' => 2026, 'amount' => '100.00', 'status' => 'Active']);
        Student::factory()->create();

        $this->actingAs($this->leader())->get('/annual-fees')->assertDontSee('uninvoiced-notice', false);
    }
}
