<x-app-layout>
    <x-slot name="title">Announcements</x-slot>

    <div class="mx-auto w-full max-w-3xl px-space-lg py-space-xl">
        <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary via-primary to-primary-container p-space-lg text-on-primary shadow-sm">
            <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 h-60 w-60 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative flex items-center justify-between gap-space-md">
                <div>
                    <div class="font-label-sm text-label-sm uppercase tracking-[0.16em] text-on-primary/80">Notices</div>
                    <h1 class="mt-space-sm font-heading text-[32px] font-semibold leading-[1.15] tracking-tight">Announcements</h1>
                    <p class="mt-space-xs font-body-md text-body-md text-on-primary/90">Notices from the capstone coordinator.</p>
                </div>
                <span class="material-symbols-outlined hidden text-[56px] text-on-primary/40 sm:block" aria-hidden="true">campaign</span>
            </div>
        </header>

        <div class="mt-space-lg space-y-space-md">
            @forelse ($announcements as $a)
                <article class="relative overflow-hidden rounded-2xl bg-surface-container-lowest p-space-md pl-space-lg ring-1 ring-outline-variant/40">
                    <span class="absolute inset-y-0 left-0 w-1.5 bg-primary"></span>
                    <h2 class="flex items-center gap-space-xs font-title-md text-[17px] font-semibold text-on-surface"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-fixed text-primary"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">campaign</span></span>{{ $a->title }}</h2>
                    <p class="mt-space-xs whitespace-pre-line font-body-md text-body-md text-on-surface">{{ $a->body }}</p>
                    <div class="mt-space-sm font-body-sm text-body-sm text-secondary">{{ $a->author?->name ?? 'The coordinator' }} · {{ $a->created_at->format('M j, Y g:i A') }}@if ($a->expires_on) · until {{ $a->expires_on->format('M j') }}@endif</div>
                </article>
            @empty
                <p class="flex items-center gap-2 rounded-2xl bg-surface-container-lowest p-space-md font-body-md text-body-md text-secondary ring-1 ring-outline-variant/40"><span class="material-symbols-outlined text-[22px] text-outline">notifications_off</span>No announcements right now.</p>
            @endforelse
        </div>
        <div class="mt-space-md">{{ $announcements->links() }}</div>
    </div>
</x-app-layout>
