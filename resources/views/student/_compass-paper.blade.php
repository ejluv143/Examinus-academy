<article class="h-full rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 transition hover:shadow-md">
    @if ($why)<span class="rounded-full px-2 py-0.5 font-label-sm text-label-sm font-semibold" style="background: color-mix(in srgb, var(--color-primary) 12%, transparent); color: var(--color-primary)">{{ $why }}</span>@endif
    <h4 class="mt-1 font-label-md text-label-md font-semibold text-on-surface">@if ($p['url'])<a href="{{ $p['url'] }}" target="_blank" rel="noopener noreferrer" class="hover:underline">{{ $p['title'] }}</a>@else{{ $p['title'] }}@endif</h4>
    <p class="font-body-sm text-body-sm text-secondary">{{ collect([$p['authors'], $p['year'], $p['venue'], $p['cited'].' citations'])->filter()->implode(' · ') }}</p>
    @if ($p['abstract'])<p class="mt-space-xs font-body-sm text-body-sm text-on-surface">{{ $p['abstract'] }}</p>@endif
</article>
