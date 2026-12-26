<x-app-layout title="Modules">
    <x-page-header :title="'Welcome, '.auth()->user()->name" description="Choose where you want to work."/>

    @if ($feeYear && $uninvoiced->isNotEmpty())
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-900" data-testid="uninvoiced-notice">
            <h2 class="font-semibold">{{ $uninvoiced->count() }} active {{ \Illuminate\Support\Str::plural('scout', $uninvoiced->count()) }} not invoiced for the {{ $feeYear->year }} annual fee</h2>
            <p class="mt-1 text-sm">The {{ $feeYear->year }} fee is {{ scout_money($feeYear->amount) }}. Create an invoice for each scout below.</p>
            <ul class="mt-3 divide-y divide-amber-200 text-sm">
                @foreach ($uninvoiced->take(10) as $person)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span><span class="font-medium">{{ $person['name'] }}</span> <span class="opacity-75">· {{ $person['national_id'] }}@if ($person['section']) · {{ $person['section'] }}@endif</span></span>
                        <form method="POST" action="{{ route('annual-fees.generate.store', $feeYear) }}">
                            @csrf
                            <input type="hidden" name="people[]" value="{{ $person['key'] }}">
                            <input type="hidden" name="sections[{{ $person['key'] }}]" value="{{ $person['section'] }}">
                            <button class="btn-primary btn-sm">Generate invoice</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                @if ($uninvoiced->count() > 10)<span>and {{ $uninvoiced->count() - 10 }} more.</span>@endif
                <x-confirm :action="route('annual-fees.generate-all', $feeYear)" label="Invoice all {{ $uninvoiced->count() }}" variant="accent" title="Invoice every active scout for {{ $feeYear->year }}" :message="'Creates a '.scout_money($feeYear->amount).' invoice for each of the '.$uninvoiced->count().' scouts above.'" confirm="Create invoices"/>
                <a href="{{ route('annual-fees.generate', $feeYear) }}" class="underline">Choose people</a>
            </div>
        </div>
    @endif

    @if ($modules === [])
        <x-empty message="Your account does not have any modules yet. Please contact an administrator."/>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($modules as $module)
                <a href="{{ route('modules.enter', $module['key']) }}" class="group flex items-start gap-4 rounded-2xl border p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg {{ \App\Support\Tones::for($module['key']) }}" data-module="{{ $module['key'] }}">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/70 dark:bg-white/10">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="{{ \App\Support\Icons::path($module['icon']) }}"/></svg>
                    </span>
                    <span>
                        <span class="block text-lg font-semibold">{{ $module['title'] }}</span>
                        <span class="mt-1 block text-sm opacity-75">{{ $module['description'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    @endif
</x-app-layout>
