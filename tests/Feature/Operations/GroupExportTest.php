<?php

namespace Tests\Feature\Operations;

use App\Models\Group;
use App\Models\Student;
use App\Services\GroupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class GroupExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_groups_download_as_excel_with_sub_group_detail_and_leaders_only_get_their_own(): void
    {
        $admin = $this->admin();
        $leader = $this->leader();
        $inSub = Student::factory()->create(['name' => 'Aminath InSub']);
        $loose = Student::factory()->create(['name' => 'Ben Loose']);
        $mine = Group::factory()->ledBy($leader)->withMembers($inSub, $loose)->create(['name' => 'Eagle Patrol']);
        $theirs = Group::factory()->create(['name' => 'Hidden Patrol']);
        $service = app(GroupService::class);
        $sub = $service->addSubgroup($mine, 'Red Six', $admin);
        $service->addSubgroup($mine, 'Empty Six', $admin);
        $service->assignSubgroups($mine, [$inSub->id => $sub->id], $admin);

        $response = $this->actingAs($leader)->get(route('groups.export'))->assertOk();
        $book = IOFactory::load($response->getFile()->getPathname());

        $groups = $book->getSheetByName('Groups')->toArray();
        $names = array_column($groups, 0);
        $this->assertContains('Eagle Patrol', $names);
        $this->assertNotContains('Hidden Patrol', $names);
        $row = $groups[array_search('Eagle Patrol', $names, true)];
        $this->assertSame(2, (int) $row[4]);
        $this->assertStringContainsString('Red Six (1)', $row[7]);
        $this->assertStringContainsString('Empty Six (0)', $row[7]);
        $this->assertSame(1, (int) $row[8]);

        $members = $book->getSheetByName('Members by sub group')->toArray();
        $this->assertContains(['Eagle Patrol', 'Red Six', 'Aminath InSub'], array_map(fn ($r) => array_slice($r, 0, 3), $members));
        $this->assertContains(['Eagle Patrol', '—', 'Ben Loose'], array_map(fn ($r) => array_slice($r, 0, 3), $members));
        $this->assertContains(['Eagle Patrol', 'Empty Six', '(no scouts)'], array_map(fn ($r) => array_slice($r, 0, 3), $members));

        $this->actingAs($admin)->get(route('groups.index'))->assertSee('data-testid="export-groups"', false);
    }
}
