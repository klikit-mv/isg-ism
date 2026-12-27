<?php

namespace Tests\Feature\Certificates;

use App\Enums\CertificateType;
use App\Models\LeadershipRecord;
use App\Models\Student;
use App\Services\CertificateGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadershipPostTest extends TestCase
{
    use CertificateTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCertificates();
    }

    public function test_only_an_admin_manages_the_posts_and_the_form_offers_them_as_a_dropdown(): void
    {
        $admin = $this->admin();

        $this->actingAs($this->leader())->get(route('leadership-posts.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('leadership-posts.store'), ['name' => 'Assistant Troop Leader', 'senior' => 1])->assertSessionHas('success');
        $this->actingAs($admin)->post(route('leadership-posts.store'), ['name' => 'assistant troop leader'])->assertSessionHas('error');

        $this->actingAs($admin)->get(route('leadership.create'))
            ->assertOk()
            ->assertSee('<option value="Assistant Troop Leader"', false)
            ->assertSee('<option value="Patrol Leader"', false);

        $this->actingAs($admin)->delete(route('leadership-posts.destroy'), ['name' => 'Assistant Troop Leader'])->assertSessionHas('success');
        $this->actingAs($admin)->get(route('leadership.create'))->assertDontSee('<option value="Assistant Troop Leader"', false);
    }

    public function test_a_post_outside_the_list_is_refused(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($this->admin())->post(route('leadership.store'), ['student_id' => $student->id, 'post' => 'Made Up', 'patrol_or_six' => 'Eagle', 'start_date' => '2026-01-10'])
            ->assertSessionHasErrors('post');
    }

    public function test_a_patrol_post_needs_a_patrol_and_drops_the_troop(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();

        $this->actingAs($admin)->post(route('leadership.store'), ['student_id' => $student->id, 'post' => 'Patrol Leader', 'start_date' => '2026-01-10'])->assertSessionHasErrors('patrol_or_six');

        $this->actingAs($admin)->post(route('leadership.store'), ['student_id' => $student->id, 'post' => 'Patrol Leader', 'patrol_or_six' => 'Eagle', 'troop_or_group' => 'Ignored', 'start_date' => '2026-01-10'])->assertSessionHasNoErrors();
        $record = LeadershipRecord::query()->firstOrFail();
        $this->assertSame('Eagle', $record->patrol_or_six);
        $this->assertSame('', $record->troop_or_group);
    }

    public function test_a_senior_post_needs_a_troop_and_has_no_patrol_and_the_certificate_prints_month_and_year(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create(['name' => 'Ibrahim Naseem']);
        $this->template(CertificateType::Leadership);

        $this->actingAs($admin)->post(route('leadership.store'), ['student_id' => $student->id, 'post' => 'Troop Leader', 'patrol_or_six' => 'Eagle', 'start_date' => '2026-03-15'])->assertSessionHasErrors('troop_or_group');

        $this->actingAs($admin)->post(route('leadership.store'), ['student_id' => $student->id, 'post' => 'Troop Leader', 'patrol_or_six' => 'Eagle', 'troop_or_group' => '1st Addu Troop', 'start_date' => '2026-03-15'])->assertSessionHasNoErrors();
        $record = LeadershipRecord::query()->firstOrFail();
        $this->assertSame('', $record->patrol_or_six);
        $this->assertSame('1st Addu Troop', $record->troop_or_group);

        $certificate = app(CertificateGenerationService::class)->generateLeadershipCertificate($record, $admin);
        $html = app(CertificateGenerationService::class)->previewHtml($certificate);

        foreach (['Ibrahim Naseem', 'Troop Leader', '1st Addu Troop', 'March 2026'] as $printed) {
            $this->assertStringContainsString($printed, $html);
        }

        $this->assertStringNotContainsString('15 March', $html);
        $this->assertStringNotContainsString('Eagle', $html);
    }
}
