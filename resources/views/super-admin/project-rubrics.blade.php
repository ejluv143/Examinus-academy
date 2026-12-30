<x-app-layout>
    <x-slot name="title">Project Rubrics</x-slot>

    <div class="mx-auto w-full max-w-7xl px-space-md py-space-xl sm:px-space-lg">
        <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Project rubrics</h1>
        <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">{{ count(array_intersect(array_keys($rubrics), $enabled)) }} of {{ count($rubrics) }} are on. Panels can only use a rubric that is on. Switching one off hides it and deletes nothing already scored.</p>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif

        {{-- A rubric that is on is lit: navy board. One that is off stays on the page's own surface. --}}
        <div class="mt-space-lg grid grid-cols-1 items-start gap-space-md lg:grid-cols-2">
            @foreach ($rubrics as $key => $rubric)
                @php($on = in_array($key, $enabled, true))
                <section aria-labelledby="rubric-{{ $key }}" class="rounded-2xl p-space-md sm:p-space-lg {{ $on ? 'bg-board text-on-board' : 'bg-surface-container-low text-secondary' }}">
                    <div class="flex items-start justify-between gap-space-md">
                        <h2 id="rubric-{{ $key }}" class="font-heading text-[18px] font-semibold leading-snug {{ $on ? 'text-white' : 'text-on-surface' }}">{{ $rubric['name'] }}</h2>
                        <form method="POST" action="{{ route('super-admin.rubrics.toggle', $key) }}" class="shrink-0">@csrf
                            <button aria-label="{{ $on ? 'Switch off' : 'Switch on' }} {{ $rubric['name'] }}" class="rounded-lg px-space-md py-2 font-label-md text-label-md font-medium {{ $on ? 'bg-board-seat text-white hover:bg-board-seat-hover' : 'bg-primary text-on-primary hover:opacity-90' }}">{{ $on ? 'Switch off' : 'Switch on' }}</button>
                        </form>
                    </div>
                    <p class="mt-space-xs font-body-md text-body-md">{{ $rubric['summary'] }}</p>

                    <div class="mt-space-md flex h-8 gap-0.5" aria-hidden="true">
                        @foreach ($rubric['criteria'] as $c)
                            <span title="{{ $c['label'] }}: {{ $c['weight'] }}%" style="flex: {{ $c['weight'] }}" class="flex items-center justify-center rounded-t-lg rounded-b-[3px] text-[11px] font-semibold {{ $on ? 'bg-board-seat-hover text-white' : 'bg-surface-container-highest text-on-surface' }}">{{ $c['weight'] }}</span>
                        @endforeach
                    </div>

                    <details class="group mt-space-md">
                        <summary class="flex cursor-pointer list-none items-center gap-space-xs font-label-md text-label-md font-medium {{ $on ? 'text-white' : 'text-primary' }}"><span class="material-symbols-outlined text-[20px] transition-transform group-open:rotate-90" aria-hidden="true">chevron_right</span>{{ count($rubric['criteria']) }} criteria, {{ count($rubric['deliverables']) }} deliverables</summary>
                        <dl class="mt-space-sm space-y-space-xs font-body-md text-body-md">
                            @foreach ($rubric['criteria'] as $c)
                                <div class="flex items-baseline justify-between gap-space-md"><dt>{{ $c['label'] }}</dt><dd class="font-semibold tabular-nums {{ $on ? 'text-white' : 'text-on-surface' }}">{{ $c['weight'] }}%</dd></div>
                            @endforeach
                        </dl>
                        <h3 class="mt-space-md font-body-md text-body-md font-semibold {{ $on ? 'text-white' : 'text-on-surface' }}">Expected deliverables</h3>
                        <ul class="mt-1 list-disc space-y-0.5 pl-5 font-body-md text-body-md">@foreach ($rubric['deliverables'] as $d)<li>{{ $d }}</li>@endforeach</ul>
                    </details>
                </section>
            @endforeach
        </div>
    </div>
</x-app-layout>
