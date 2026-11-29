<x-app-layout title="Leadership posts">
    <x-page-header title="Leadership posts" description="The posts offered when a leadership record is added. A senior post belongs to a troop or group and has no patrol or six.">
        <x-slot:actions><a href="{{ route('leadership.index') }}" class="btn-secondary">Back</a></x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card">
            <h2 class="mb-3 font-semibold">Posts</h2>
            <ul class="divide-y divide-gray-100 dark:divide-gray-700" data-testid="post-list">
                @foreach ($posts as $post)
                    <li class="flex items-center justify-between gap-3 py-2 text-sm">
                        <span>{{ $post['name'] }} <x-badge :tone="$post['senior'] ? 'purple' : 'blue'">{{ $post['senior'] ? 'Senior · troop or group' : 'Patrol or six' }}</x-badge></span>
                        <x-confirm :action="route('leadership-posts.destroy')" method="DELETE" label="Remove" variant="secondary" message="Remove “{{ $post['name'] }}” from the list? Existing records keep it.">
                            <input type="hidden" name="name" value="{{ $post['name'] }}">
                        </x-confirm>
                    </li>
                @endforeach
            </ul>
        </div>

        <form method="POST" action="{{ route('leadership-posts.store') }}" class="card space-y-4">
            @csrf
            <h2 class="font-semibold">Add a post</h2>
            <x-form.input name="name" label="Post name" required placeholder="e.g. Assistant Troop Leader"/>
            <x-form.checkbox name="senior" label="Senior post (troop or group, no patrol or six)"/>
            <button class="btn-primary">Add post</button>
        </form>
    </div>
</x-app-layout>
