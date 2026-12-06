<x-app-layout>
    <x-slot name="title">Announcements</x-slot>

    @php
        $field = 'mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary';
        $v = fn ($key, $fallback = '') => old($key, $editing?->{$key} ?? $fallback);
    @endphp

    <div class="mx-auto w-full max-w-4xl px-space-lg py-space-xl">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Capstone Coordinator</div>
        <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Announce<span class="text-primary">ments</span></h1>
        <p class="mt-1 font-body-md text-body-md text-secondary">Post a notice for students, for faculty, or for everyone. It shows at the top of their dashboard and rings their bell once, when you post it.</p>

        @if (session('status'))
            <div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
        @endif

        <form method="POST" action="{{ $editing ? route('announcements.update', $editing) : route('announcements.store') }}" class="mt-space-lg space-y-space-sm rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
            @csrf
            @if ($editing) @method('PUT') @endif
            <h2 class="font-title-md text-title-md font-semibold text-on-surface">{{ $editing ? 'Edit announcement' : 'New announcement' }}</h2>
            <label class="block font-label-md text-label-md font-semibold text-on-surface-variant">Title
                <input name="title" value="{{ $v('title') }}" maxlength="160" required class="{{ $field }}" placeholder="e.g. Proposal defense schedule is out">
            </label>
            <label class="block font-label-md text-label-md font-semibold text-on-surface-variant">Message
                <textarea name="body" rows="5" maxlength="5000" required class="{{ $field }}" placeholder="What do people need to know or do?">{{ $v('body') }}</textarea>
            </label>
            <div class="grid gap-space-sm md:grid-cols-2">
                <label class="block font-label-md text-label-md font-semibold text-on-surface-variant">Who sees it
                    <select name="audience" class="{{ $field }}">
                        @foreach (\App\Models\Announcement::AUDIENCES as $key => $label)
                            <option value="{{ $key }}" @selected($v('audience', 'everyone') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block font-label-md text-label-md font-semibold text-on-surface-variant">Hide after (optional)
                    <input type="date" name="expires_on" value="{{ old('expires_on', $editing?->expires_on?->format('Y-m-d')) }}" min="{{ now()->toDateString() }}" class="{{ $field }}">
                </label>
            </div>
            <div class="flex items-center gap-space-sm pt-space-xs">
                <button class="rounded-full bg-primary px-space-md py-2 font-label-md text-label-md font-semibold text-on-primary hover:opacity-90">{{ $editing ? 'Save changes' : 'Post announcement' }}</button>
                @if ($editing)<a href="{{ route('announcements.index') }}" class="font-label-md text-label-md font-semibold text-secondary hover:underline">Cancel</a>@endif
            </div>
        </form>

        <h2 class="mt-space-xl font-title-md text-title-md font-semibold text-on-surface">Posted</h2>
        <div class="mt-space-sm divide-y divide-outline-variant/40">
            @forelse ($announcements as $a)
                <div class="py-space-md">
                    <div class="flex flex-wrap items-center gap-space-xs">
                        <span class="font-title-md text-[15px] font-semibold text-on-surface">{{ $a->title }}</span>
                        <span class="rounded-full bg-surface-container px-2 py-0.5 font-label-sm text-label-sm font-semibold text-secondary">{{ $a->audienceLabel() }}</span>
                        @unless ($a->isLive())<span class="rounded-full bg-amber-100 px-2 py-0.5 font-label-sm text-label-sm font-semibold text-amber-900">Hidden since {{ $a->expires_on->format('M j') }}</span>@endunless
                    </div>
                    <p class="mt-1 whitespace-pre-line font-body-md text-body-md text-on-surface">{{ $a->body }}</p>
                    <div class="mt-1 flex flex-wrap items-center gap-space-sm font-body-sm text-body-sm text-secondary">
                        <span>{{ $a->author?->name ?? 'Unknown' }} · {{ $a->created_at->format('M j, Y g:i A') }}@if ($a->expires_on && $a->isLive()) · until {{ $a->expires_on->format('M j') }}@endif</span>
                        <a href="{{ route('announcements.index', ['edit' => $a->id]) }}" class="font-label-md text-label-md font-semibold text-primary hover:underline">Edit</a>
                        <form method="POST" action="{{ route('announcements.destroy', $a) }}" onsubmit="return confirm('Delete this announcement? People will no longer see it.')">@csrf @method('DELETE')<button class="font-label-md text-label-md font-semibold text-error hover:underline">Delete</button></form>
                    </div>
                </div>
            @empty
                <p class="py-space-md font-body-md text-body-md text-secondary">Nothing posted yet.</p>
            @endforelse
        </div>
        <div class="mt-space-md">{{ $announcements->links() }}</div>
    </div>
</x-app-layout>
