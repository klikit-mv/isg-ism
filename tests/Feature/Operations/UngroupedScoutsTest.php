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

    public function test_scout_removed_from_their_only_group_becomes_inactive(): void
    {
        $admin = $this->admin();
        $group = Group::factory()->create();
        $other = Group::factory()->create();
        [$leaving, $staying, $elsewhere] = Student::factory()->count(3)->create();
        $group->members()->attach([$leaving->id, $staying->id, $elsewhere->id]);
        $other->members()->attach($elsewhere->id);

        app(GroupService::class)->syncMembership($group, [$staying->id], [$admin->id], [], $admin);

        $this->assertSame(StudentStatus::Inactive, $leaving->fresh()->status);
        $this->assertSame('Not in any group', $leaving->fresh()->status_reason);
        $this->assertSame(StudentStatus::Active, $staying->fresh()->status);
        $this->assertSame(StudentStatus::Active, $elsewhere->fresh()->status);
    }

    public function test_command_makes_every_ungrouped_active_scout_inactive(): void
    {
        $this->admin();
        $grouped = Student::factory()->create();
        $ungrouped = Student::factory()->create();
        Group::factory()->create()->members()->attach($grouped->id);

        $this->artisan('scout:deactivate-ungrouped')->assertSuccessful();

        $this->assertSame(StudentStatus::Active, $grouped->fresh()->status);
        $this->assertSame(StudentStatus::Inactive, $ungrouped->fresh()->status);
    }

    public function test_admin_home_lists_scouts_without_an_invoice_and_can_invoice_one(): void
    {
        $admin = $this->admin();
        $year = AnnualFeeYear::query()->create(['year' => 2026, 'amount' => '100.00', 'status' => 'Active']);
        $missing = Student::factory()->create(['name' => 'Missing Invoice']);
        $billed = Student::factory()->create(['name' => 'Already Billed']);
        AnnualFee::query()->create(['annual_fee_year_id' => $year->id, 'student_id' => $billed->id, 'person_type' => 'Student', 'amount' => '100.00', 'paid_amount' => '0.00', 'outstanding_amount' => '100.00', 'status' => 'Pending']);

        $this->actingAs($admin)->get('/dashboard')
            ->assertSee('uninvoiced-notice', false)
            ->assertSee('Missing Invoice')
            ->assertDontSee('Already Billed');

        $this->actingAs($admin)->post("/annual-fees/years/{$year->uuid}/generate", ['people' => ['s'.$missing->id]])->assertSessionHas('success');

        $this->actingAs($admin)->get('/dashboard')->assertDontSee('uninvoiced-notice', false);
    }

    public function test_leader_does_not_see_the_invoice_notice(): void
    {
        AnnualFeeYear::query()->create(['year' => 2026, 'amount' => '100.00', 'status' => 'Active']);
        Student::factory()->create();

        $this->actingAs($this->leader())->get('/dashboard')->assertDontSee('uninvoiced-notice', false);
    }
}
