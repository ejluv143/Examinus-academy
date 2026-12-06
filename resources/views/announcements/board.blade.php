<x-app-layout>
    <x-slot name="title">Announcements</x-slot>

    <div class="mx-auto w-full max-w-3xl px-space-lg py-space-xl">
        <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Announce<span class="text-primary">ments</span></h1>
        <p class="mt-1 font-body-md text-body-md text-secondary">Notices from the capstone coordinator.</p>

        <div class="mt-space-lg space-y-space-sm">
            @forelse ($announcements as $a)
                <article class="rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                    <h2 class="flex items-center gap-space-xs font-title-md text-[16px] font-semibold text-on-surface"><span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">campaign</span>{{ $a->title }}</h2>
                    <p class="mt-1 whitespace-pre-line font-body-md text-body-md text-on-surface">{{ $a->body }}</p>
                    <div class="mt-space-xs font-body-sm text-body-sm text-secondary">{{ $a->author?->name ?? 'The coordinator' }} · {{ $a->created_at->format('M j, Y g:i A') }}@if ($a->expires_on) · until {{ $a->expires_on->format('M j') }}@endif</div>
                </article>
            @empty
                <p class="font-body-md text-body-md text-secondary">No announcements right now.</p>
            @endforelse
        </div>
        <div class="mt-space-md">{{ $announcements->links() }}</div>
    </div>
</x-app-layout>
