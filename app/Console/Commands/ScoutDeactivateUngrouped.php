<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Services\StudentService;
use Illuminate\Console\Command;

class ScoutDeactivateUngrouped extends Command
{
    protected $signature = 'scout:deactivate-ungrouped';

    protected $description = 'Make every active scout who is not in any group inactive';

    public function handle(StudentService $students): int
    {
        $actor = User::query()->withRole(Role::Admin)->orderBy('id')->first();

        if (! $actor) {
            $this->error('No admin account exists to record the change.');

            return self::FAILURE;
        }

        $this->info($students->deactivateUngrouped($actor).' scout(s) made inactive.');

        return self::SUCCESS;
    }
}
