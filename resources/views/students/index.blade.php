<x-app-layout title="Students">
    <x-page-header title="Students" :description="$pendingCount ? $pendingCount.' registration'.($pendingCount === 1 ? '' : 's').' waiting for verification.' : 'The scout registry.'">
        <x-slot:actions>
            @if (Route::has('students.import') && auth()->user()->can('import', \App\Models\Student::class))
                <a href="{{ route('students.import') }}" class="btn-secondary">Import from Excel</a>
            @endif
            @can('create', \App\Models\Student::class)
                <a href="{{ route('students.create') }}" class="btn-primary">Enrol scout</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($ungrouped->isNotEmpty())
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-amber-900" data-testid="ungrouped-notice">
            <span class="font-semibold">{{ $ungrouped->count() }} active {{ \Illuminate\Support\Str::plural('scout', $ungrouped->count()) }} not in any group</span>
            <button type="button" class="btn-primary btn-sm" x-data x-on:click="$dispatch('open-modal', 'ungrouped-scouts')">View and make inactive</button>
        </div>
        <x-modal name="ungrouped-scouts" title="Scouts not in any group" maxWidth="xl">
            <form method="POST" action="{{ route('students.deactivate-ungrouped') }}" x-data="{ all: false }">
                @csrf
                <p class="mb-2 text-sm text-gray-600 dark:text-gray-300">Scouts who belong to a group stay active. Tick the scouts to make inactive (reason: "Not in any group").</p>
                <label class="mb-1 flex items-center gap-2 text-sm font-medium"><input type="checkbox" x-model="all" x-on:change="$root.querySelectorAll('input[name=\'students[]\']').forEach(c => c.checked = all)" class="rounded border-gray-300 text-navy-600"> Select all</label>
                <ul class="divide-y divide-gray-100 text-sm dark:divide-gray-700" data-testid="ungrouped-list">
                    @foreach ($ungrouped as $person)
                        <li class="py-1.5"><label class="flex items-center gap-2"><input type="checkbox" name="students[]" value="{{ $person->id }}" class="rounded border-gray-300 text-navy-600"> <span class="font-medium">{{ $person->name }}</span> <span class="text-gray-500">· {{ $person->national_id }} · {{ $person->section?->value }}</span></label></li>
                    @endforeach
                </ul>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" x-on:click="$dispatch('close-modal', 'ungrouped-scouts')">Cancel</button>
                    <button class="btn-primary">Make selected inactive</button>
                </div>
            </form>
        </x-modal>
    @endif

    <x-filters>
        <x-form.input name="q" label="Search" :value="request('q')" placeholder="Name, National ID or index"/>
        <x-form.select name="section" label="Section" :options="\App\Enums\ScoutSection::options()" :value="request('section')" placeholder="Any section"/>
        <x-form.select name="status" label="Status" :options="\App\Enums\StudentStatus::options()" :value="request('status')" placeholder="Any status"/>
        <x-form.select name="group" label="Group" :options="['none' => 'Not in any group']" :value="request('group')" placeholder="Any"/>
    </x-filters>

    @if ($students->isEmpty())
        <x-empty message="No scouts match these filters."/>
    @else
        <x-table :headers="[['label' => 'Scout', 'sort' => 'name'], ['label' => 'Index', 'sort' => 'index'], ['label' => 'National ID', 'sort' => 'national_id'], ['label' => 'Section', 'sort' => 'section'], ['label' => 'Status', 'sort' => 'status'], '']">
            @foreach ($students as $student)
                <tr>
                    <td data-label="Scout">
                        <a href="{{ route('students.show', $student) }}" class="flex items-center gap-3 font-medium hover:underline">
                            @include('students.partials.avatar', ['student' => $student, 'size' => 'h-8 w-8'])
                            {{ $student->name }}
                        </a>
                    </td>
                    <td data-label="Index">{{ $student->index_number }}</td>
                    <td data-label="National ID">{{ $student->national_id }}</td>
                    <td data-label="Section"><x-badge :value="$student->section"/></td>
                    <td data-label="Status"><x-badge :value="$student->status"/></td>
                    <td class="whitespace-nowrap text-right">
                        @if ($student->status === \App\Enums\StudentStatus::Pending && auth()->user()->can('verify', $student))
                            <form method="POST" action="{{ route('students.verify', $student) }}" class="inline">@csrf<button class="btn-accent btn-sm">Verify</button></form>
                        @endif
                        <a href="{{ route('students.show', $student) }}" class="link ml-2">Open</a>
                    </td>
                </tr>
            @endforeach
        </x-table>
        <div class="mt-4">{{ $students->links() }}</div>
    @endif
</x-app-layout>
