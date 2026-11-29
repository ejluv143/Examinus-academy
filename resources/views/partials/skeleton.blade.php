{{-- Shown over the page content when a page takes longer than a moment to arrive. Generic on purpose: it fits any screen. --}}
<div id="page-skeleton" class="absolute inset-0 z-30 hidden bg-surface pt-16" aria-hidden="true">
    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        <div class="skeleton h-3 w-40"></div>
        <div class="skeleton mt-space-sm h-8 w-72 max-w-full"></div>
        <div class="skeleton mt-space-sm h-4 w-[28rem] max-w-full"></div>

        <div class="mt-space-xl grid grid-cols-2 gap-space-md md:grid-cols-4">
            @foreach (range(1, 4) as $i)<div class="skeleton h-24"></div>@endforeach
        </div>

        <div class="mt-space-xl space-y-space-sm border-y border-outline-variant/40 py-space-md">
            @foreach (range(1, 5) as $i)
                <div class="flex items-center gap-space-md py-space-xs">
                    <div class="skeleton h-9 w-9 shrink-0 rounded-full"></div>
                    <div class="flex-1 space-y-2"><div class="skeleton h-4 w-2/5"></div><div class="skeleton h-3 w-3/5"></div></div>
                    <div class="skeleton hidden h-8 w-24 sm:block"></div>
                </div>
            @endforeach
        </div>
    </div>
</div>
