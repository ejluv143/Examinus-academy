@props(['eyebrow' => [], 'title', 'subtitle' => null])

{{-- The gradient banner at the top of a coordinator page: a small label line, the title, one sentence, and
     (slot) the page's actions and numbers on the right. The theme colours for `header.bg-gradient-to-br` are in app.css. --}}
<header class="relative rounded-3xl bg-gradient-to-br from-primary via-primary to-primary-container p-space-lg text-on-primary shadow-sm">
    <div class="pointer-events-none absolute inset-0 overflow-hidden rounded-3xl">
        <div class="absolute -right-20 -top-24 h-72 w-72 rounded-full bg-white/10 blur-2xl"></div>
        <div class="absolute -bottom-28 left-1/3 h-60 w-60 rounded-full bg-white/10 blur-3xl"></div>
    </div>
    <div class="relative flex flex-col justify-between gap-space-md lg:flex-row lg:items-center">
        <div class="max-w-2xl">
            <div class="flex flex-wrap items-center gap-x-space-sm font-label-sm text-label-sm uppercase tracking-[0.16em] text-on-primary/80">
                @foreach ((array) $eyebrow as $i => $part)@if ($i > 0)<span class="h-px w-6 bg-on-primary/40"></span>@endif<span>{{ $part }}</span>@endforeach
            </div>
            <h1 class="mt-space-sm font-heading text-[32px] font-semibold leading-[1.15] tracking-tight">{{ $title }}</h1>
            @isset($sub)<p class="mt-space-xs font-body-md text-body-md text-on-primary/90">{{ $sub }}</p>@elseif ($subtitle)<p class="mt-space-xs font-body-md text-body-md text-on-primary/90">{{ $subtitle }}</p>@endisset
        </div>
        @if (! $slot->isEmpty())<div class="flex flex-wrap items-center gap-space-sm">{{ $slot }}</div>@endif
    </div>
</header>
