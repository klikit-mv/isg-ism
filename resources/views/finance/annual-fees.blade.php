<x-app-layout title="Annual fees">
    <x-page-header title="Annual fees" description="Yearly membership fees for scouts and leaders.">
        <x-slot:actions>
            @if ($canManageYears)
                <a href="{{ route('annual-fees.years') }}" class="btn-secondary">Fee years</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @foreach ($uninvoiced as $row)
        @php($feeYear = $row['year'])
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-amber-900" data-testid="uninvoiced-notice" data-year="{{ $feeYear->year }}">
            <span class="font-semibold">{{ $feeYear->year }}: {{ $row['people']->count() }} active {{ \Illuminate\Support\Str::plural('scout', $row['people']->count()) }} not invoiced</span>
            <button type="button" class="btn-primary btn-sm" x-data x-on:click="$dispatch('open-modal', 'uninvoiced-{{ $feeYear->year }}')">View and generate</button>
        </div>
        <x-modal name="uninvoiced-{{ $feeYear->year }}" title="{{ $feeYear->year }}: scouts not invoiced" maxWidth="xl">
            <p class="mb-2 text-sm text-gray-600 dark:text-gray-300">The {{ $feeYear->year }} fee is {{ scout_money($feeYear->amount) }}. Create an invoice for each scout who needs one.</p>
            <ul class="divide-y divide-gray-100 text-sm dark:divide-gray-700" data-testid="uninvoiced-list">
                @foreach ($row['people'] as $person)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span><span class="font-medium">{{ $person['name'] }}</span> <span class="text-gray-500">· {{ $person['national_id'] }}@if ($person['section']) · {{ $person['section'] }}@endif</span></span>
                        <form method="POST" action="{{ route('annual-fees.generate.store', $feeYear) }}">
                            @csrf
                            <input type="hidden" name="people[]" value="{{ $person['key'] }}">
                            <input type="hidden" name="sections[{{ $person['key'] }}]" value="{{ $person['section'] }}">
                            <button class="btn-primary btn-sm">Generate invoice</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 flex flex-wrap items-center gap-3 text-sm">
                <x-confirm :action="route('annual-fees.generate-all', $feeYear)" label="Invoice all {{ $row['people']->count() }}" variant="accent" title="Invoice every active scout for {{ $feeYear->year }}" :message="'Creates a '.scout_money($feeYear->amount).' invoice for each of the '.$row['people']->count().' scouts listed.'" confirm="Create invoices"/>
                <a href="{{ route('annual-fees.generate', $feeYear) }}" class="link">Choose people</a>
            </div>
        </x-modal>
    @endforeach

    <div class="mb-4 grid grid-cols-3 gap-3">
        <x-stat label="Records" :value="$stats['records']"/>
        <x-stat label="Fully paid" :value="$stats['paid']" tone="gold"/>
        <x-stat label="Total billed" :value="scout_money($stats['billed'])"/>
    </div>

    <x-filters>
        <x-form.input name="q" label="Name or National ID" :value="request('q')"/>
        <x-form.select name="year" label="Year" :options="$years" :value="request('year')" placeholder="Any year"/>
        <x-form.select name="section" label="Section" :options="\App\Enums\ScoutSection::options()" :value="request('section')" placeholder="Any section"/>
        <x-form.select name="status" label="Status" :options="collect(\App\Enums\FeeStatus::options())->except('Void')->all()" :value="request('status')" placeholder="Any status"/>
    </x-filters>

    @if ($fees->isEmpty())
        <x-empty message="No annual fees match these filters."/>
    @else
        <x-table :headers="[['label' => 'Year', 'sort' => 'year'], ['label' => 'Person', 'sort' => 'person'], ['label' => 'Type', 'sort' => 'type'], ['label' => 'Section', 'sort' => 'section'], ['label' => 'Fee', 'sort' => 'fee'], ['label' => 'Paid', 'sort' => 'paid'], ['label' => 'Outstanding', 'sort' => 'outstanding'], ['label' => 'Status', 'sort' => 'status'], '']" default-sort="created:desc">
            @foreach ($fees as $fee)
                <tr>
                    <td data-label="Year">{{ $fee->feeYear?->year }}</td>
                    <td data-label="Person" class="font-medium">{{ $fee->personName() }}</td>
                    <td data-label="Type">{{ $fee->person_type->label() }}</td>
                    <td data-label="Section">{{ $fee->section?->value ?? $fee->student?->section?->value ?? '—' }}</td>
                    <td data-label="Fee">{{ scout_money($fee->amount) }}</td>
                    <td data-label="Paid">{{ scout_money($fee->paid_amount) }}</td>
                    <td data-label="Outstanding">{{ scout_money($fee->outstanding_amount) }}</td>
                    <td data-label="Status"><x-badge :value="$fee->status"/></td>
                    <td class="text-right"><x-pay-button :payable="$fee"/></td>
                </tr>
            @endforeach
        </x-table>
        <div class="mt-4">{{ $fees->links() }}</div>
    @endif

    <x-payment-modal/>
</x-app-layout>
