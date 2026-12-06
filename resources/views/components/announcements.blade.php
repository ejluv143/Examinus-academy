{{-- Current announcements for the signed-in person, shown at the top of their dashboard. --}}
@php($items = \App\Models\Announcement::query()->live()->for(auth()->user())->with('author')->latest()->limit(3)->get())
@if ($items->isNotEmpty())
    <div class="mx-auto w-full max-w-6xl px-space-lg pt-space-lg" aria-label="Announcements">
        <div class="space-y-space-sm">
            @foreach ($items as $a)
                <div class="rounded-xl bg-primary-container/30 px-space-md py-space-sm ring-1 ring-primary/20">
                    <div class="flex items-center gap-space-xs font-label-md text-label-md font-semibold text-primary"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">campaign</span>{{ $a->title }}</div>
                    <p class="mt-1 whitespace-pre-line font-body-md text-body-md text-on-surface">{{ $a->body }}</p>
                    <div class="mt-1 font-body-sm text-body-sm text-secondary">{{ $a->author?->name ?? 'The coordinator' }} · {{ $a->created_at->format('M j, Y') }}@if ($a->expires_on) · until {{ $a->expires_on->format('M j') }}@endif</div>
                </div>
            @endforeach
        </div>
    </div>
@endif
