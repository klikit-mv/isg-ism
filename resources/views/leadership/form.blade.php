@php
    $editing = $record->exists;
    $postOptions = collect($posts)->mapWithKeys(fn ($post) => [$post['name'] => $post['name']])->all();

    if ($record->post && ! isset($postOptions[$record->post])) {
        $postOptions[$record->post] = $record->post;
    }
@endphp
<x-app-layout :title="$editing ? 'Edit leadership record' : 'Add leadership record'">
    <x-page-header :title="$editing ? 'Edit leadership record' : 'Add leadership record'" description="Name, post, patrol or six (or troop or group for a senior post) and the month are printed on the certificate. The end date is kept for the record but never printed.">
        <x-slot:actions><a href="{{ $editing ? route('leadership.show', $record) : route('leadership.index') }}" class="btn-secondary">Cancel</a></x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ $editing ? route('leadership.update', $record) : route('leadership.store') }}" class="card max-w-2xl space-y-4"
        x-data="{ post: @js(old('post', $record->post ?? '')), senior: @js(collect($posts)->where('senior', true)->pluck('name')->values()->all()), get isSenior() { return this.senior.map(n => n.toLowerCase()).includes((this.post || '').toLowerCase()); } }">
        @csrf
        @if ($editing) @method('PUT') @endif
        <x-form.select name="student_id" label="Scout" :options="$students" :value="$record->student_id" placeholder="Choose a scout" required/>
        <div>
            <label class="label" for="post">Post</label>
            <select id="post" name="post" x-model="post" class="input" required>
                <option value="">Choose a post</option>
                @foreach ($postOptions as $name)
                    <option value="{{ $name }}" @selected(old('post', $record->post) === $name)>{{ $name }}</option>
                @endforeach
            </select>
            @error('post') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            @if (auth()->user()->isAdmin())
                <p class="mt-1 text-xs text-gray-500"><a class="link" href="{{ route('leadership-posts.index') }}">Manage the list of posts</a></p>
            @endif
        </div>
        <div x-show="post && ! isSenior" x-cloak>
            <x-form.input name="patrol_or_six" label="Patrol or six" :value="$record->patrol_or_six"/>
        </div>
        <div x-show="post && isSenior" x-cloak>
            <x-form.input name="troop_or_group" label="Troop or group" :value="$record->troop_or_group"/>
            <p class="mt-1 text-xs text-gray-500">A senior post belongs to a troop or group, so there is no patrol or six.</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="start_date" label="Date (printed as month and year)" type="date" :value="$record->start_date?->format('Y-m-d')" required/>
            <x-form.input name="end_date" label="End date (optional)" type="date" :value="$record->end_date?->format('Y-m-d')"/>
        </div>
        <button class="btn-primary">Save</button>
    </form>
</x-app-layout>
