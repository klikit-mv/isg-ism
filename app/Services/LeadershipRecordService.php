<?php

namespace App\Services;

use App\Models\LeadershipRecord;
use App\Models\User;
use App\Support\Pagination;
use App\Support\Sort;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class LeadershipRecordService
{
    public function __construct(private AuditLogService $audit, private LeaderScopeService $scope) {}

    /**
     * @param  array{q?: ?string, sort?: ?string, dir?: ?string}  $filters
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $query = LeadershipRecord::query()
            ->with('student', 'certificate')
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('post', 'like', "%{$term}%")
                ->orWhere('patrol_or_six', 'like', "%{$term}%")
                ->orWhere('troop_or_group', 'like', "%{$term}%")
                ->orWhereHas('student', fn ($s) => $s->where('name', 'like', "%{$term}%"))));

        $this->scope->constrainByStudent($query, $user);
        Sort::applyKey($query, $filters['sort'] ?? null, $filters['dir'] ?? null, [
            'start' => 'start_date', 'end' => 'end_date', 'post' => 'post', 'unit' => fn ($q, $dir) => $q->orderByRaw("CASE WHEN patrol_or_six <> '' THEN patrol_or_six ELSE troop_or_group END ".($dir === 'desc' ? 'DESC' : 'ASC')),
            'scout' => fn ($q, $dir) => $q->orderBy(DB::table('students')->select('name')->whereColumn('students.id', 'leadership_records.student_id'), $dir),
            'certificate' => 'certificate_id',
        ], 'start', 'desc', 'leadership_records.id');

        return $query->paginate(Pagination::MAX)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): LeadershipRecord
    {
        $record = LeadershipRecord::query()->create($this->attributes($data) + ['created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->record('leadership.created', $record, ['post' => $record->post, 'unit' => $record->unit()], $actor);

        return $record;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(LeadershipRecord $record, array $data, User $actor): LeadershipRecord
    {
        $record->update($this->attributes($data) + ['updated_by' => $actor->id]);
        $this->audit->record('leadership.updated', $record, [], $actor);

        return $record;
    }

    public function delete(LeadershipRecord $record, User $actor): void
    {
        $this->audit->record('leadership.deleted', $record, ['post' => $record->post, 'unit' => $record->unit()], $actor);
        $record->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $senior = app(LeadershipPostService::class)->isSenior($data['post']);

        return [
            'student_id' => $data['student_id'],
            'post' => $data['post'],
            'patrol_or_six' => $senior ? '' : (string) ($data['patrol_or_six'] ?? ''),
            'troop_or_group' => $senior ? (string) ($data['troop_or_group'] ?? '') : '',
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? null,
        ];
    }
}
