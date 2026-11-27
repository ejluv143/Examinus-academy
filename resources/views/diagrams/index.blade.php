<x-app-layout>
    <x-slot name="title">Diagrams</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="{ big: null, bigSvg: '', bigProblem: '', zoom: 1, panX: 0, panY: 0, drag: null,
            fit() { this.zoom = 1; this.panX = 0; this.panY = 0; },
            // Zoom keeping the point (x, y), measured inside the frame, where it is.
            zoomTo(next, x, y) { next = Math.min(8, Math.max(0.5, next)); const k = next / this.zoom; this.panX = x - (x - this.panX) * k; this.panY = y - (y - this.panY) * k; this.zoom = next; },
            wheel(e) { const r = e.currentTarget.getBoundingClientRect(); this.zoomTo(this.zoom * Math.exp(-e.deltaY / 700), e.clientX - r.left, e.clientY - r.top); },
            step(f) { const r = this.$refs.frame.getBoundingClientRect(); this.zoomTo(this.zoom * f, r.width / 2, r.height / 2); },
            down(e) { this.drag = { x: e.clientX - this.panX, y: e.clientY - this.panY }; },
            move(e) { if (this.drag) { this.panX = e.clientX - this.drag.x; this.panY = e.clientY - this.drag.y; } },
            async show(d) { this.fit(); this.big = d; this.bigSvg = ''; this.bigProblem = ''; try { this.bigSvg = await academyDiagram(d.source); } catch (e) { this.bigProblem = e.message; } },
            download() { const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([this.bigSvg], { type: 'image/svg+xml' })); a.download = this.big.title.replace(/[^\w-]+/g, '-').toLowerCase() + '.svg'; a.click(); URL.revokeObjectURL(a.href); } }"
        @keydown.escape.window="big = null" @keydown.window="if (big) { if ($event.key === '+' || $event.key === '=') step(1.25); else if ($event.key === '-') step(0.8); else if ($event.key === '0') fit(); }">

        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>{{ $term?->label ?? config('academy.term_label') }}</span><span class="h-px w-6 bg-outline-variant"></span><span>Diagrams</span></div>

        <div class="mt-space-sm flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Team <span class="text-primary">diagrams</span></h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">The workflows your teams drew. {{ auth()->user()->hasRole(\App\Enums\UserRole::Faculty) ? 'You see the teams you advise or sit on the panel of.' : 'You see every team.' }} Pick a project to read its diagrams. Students edit them; here you only read.</p>
            </div>
            <dl class="flex gap-space-lg">
                <div><dt class="font-label-sm text-label-sm text-outline">Teams</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface">{{ $teams->count() }}</dd></div>
                <div><dt class="font-label-sm text-label-sm text-outline">Diagrams</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface">{{ $total }}</dd></div>
            </dl>
        </div>

        @if ($teams->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">{{ $term ? 'There are no teams you can see yet.' : 'No term is open yet.' }}</p>

        @elseif (! $only)
            {{-- Step 1: pick a project --}}
            <section class="mt-space-xl border-t border-outline-variant/40 pt-space-lg" aria-label="Pick a project">
                <h2 class="font-heading text-[18px] font-semibold text-on-surface">Pick a project</h2>
                <p class="mt-1 font-body-sm text-body-sm text-secondary">Choose a team to see the diagrams it drew.</p>
                <ul class="mt-space-md divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                    @foreach ($teams as $t)
                        @php $n = $t->diagrams->count(); @endphp
                        <li>
                            @if ($n > 0)
                                <a href="{{ route('diagrams.index', ['team' => $t->id]) }}" class="group grid grid-cols-1 items-center gap-x-space-lg gap-y-space-xs py-space-md transition-colors hover:bg-surface-container-low/60 md:grid-cols-12">
                            @else
                                <div class="grid grid-cols-1 items-center gap-x-space-lg gap-y-space-xs py-space-md opacity-60 md:grid-cols-12">
                            @endif
                                <div class="md:col-span-4"><div class="font-label-md text-label-md font-semibold text-on-surface {{ $n > 0 ? 'group-hover:text-primary' : '' }}">{{ $t->alias }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $t->project?->code ?? 'No project code yet' }}</div></div>
                                <div class="font-body-md text-body-md text-on-surface md:col-span-5">{{ $t->project?->title ?? 'No proposal yet' }}</div>
                                <div class="flex items-center justify-between gap-space-sm md:col-span-3 md:justify-end">
                                    <span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-on-surface"><span class="h-2 w-2 rounded-full {{ $n > 0 ? 'bg-primary' : 'bg-outline-variant' }}"></span>{{ $n > 0 ? $n.' '.str('diagram')->plural($n) : 'No diagrams yet' }}</span>
                                    @if ($n > 0)<span class="material-symbols-outlined text-[18px] text-outline opacity-0 transition-opacity group-hover:opacity-100">arrow_forward</span>@endif
                                </div>
                            @if ($n > 0)</a>@else</div>@endif
                        </li>
                    @endforeach
                </ul>
            </section>

        @else
            {{-- Step 2: that project's diagrams --}}
            <section class="mt-space-xl border-t border-outline-variant/40 pt-space-lg" aria-label="Team {{ $only->alias }}">
                <a href="{{ route('diagrams.index') }}" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">arrow_back</span>All projects</a>
                <div class="mt-space-sm flex flex-wrap items-baseline justify-between gap-space-sm">
                    <div><h2 class="font-heading text-[18px] font-semibold text-on-surface">{{ $only->alias }}</h2><p class="font-body-sm text-body-sm text-secondary">{{ $only->project?->title ?? 'No proposal yet' }}</p></div>
                    <a href="{{ route('projects.show', $only) }}" class="font-label-md text-label-md font-semibold text-primary hover:underline">Open project</a>
                </div>
                @if ($only->diagrams->isEmpty())
                    <p class="mt-space-md font-body-md text-body-md text-secondary">This team has not drawn a diagram yet.</p>
                @endif
                <div class="mt-space-md grid grid-cols-1 gap-space-lg lg:grid-cols-2">
                    @foreach ($only->diagrams as $d)
                        <figure x-data="{ svg: '', problem: '' }" x-init="academyDiagram(@js($d->source)).then(s => svg = s).catch(e => problem = e.message)" class="flex flex-col rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                            <figcaption class="flex items-start justify-between gap-space-sm">
                                <div class="min-w-0"><div class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $d->title }}</div><div class="font-body-sm text-body-sm text-outline">{{ $d->graph ? 'Drawing' : 'Text' }} · edited by {{ $d->editor->name }}, {{ $d->updated_at->diffForHumans() }}</div></div>
                                <button type="button" @click="show(@js(['title' => $d->title, 'source' => $d->source, 'team' => $only->alias]))" class="flex shrink-0 items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline" aria-label="View {{ $d->title }} full size"><span class="material-symbols-outlined text-[16px]">open_in_full</span>Full size</button>
                            </figcaption>
                            <div class="mt-space-sm h-80 [&_div]:h-full [&_svg]:h-full [&_svg]:w-full [&_svg]:!max-w-none"><div x-show="svg" x-html="svg"></div><p x-show="problem" x-cloak x-text="problem" class="font-body-sm text-body-sm text-rose-600"></p><p x-show="! svg && ! problem" class="font-body-sm text-body-sm text-outline">Drawing…</p></div>
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Full size --}}
        <div x-show="big" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-on-surface/60 p-space-lg" @click.self="big = null" role="dialog" aria-modal="true" aria-label="Diagram full size">
            <div class="flex h-[85vh] w-full max-w-6xl flex-col rounded-2xl bg-surface p-space-lg shadow-2xl">
                <div class="flex items-center justify-between gap-space-sm">
                    <div><div class="font-heading text-[18px] font-semibold text-on-surface" x-text="big?.title"></div><div class="font-body-sm text-body-sm text-secondary" x-text="'Team ' + (big?.team ?? '')"></div></div>
                    <div class="flex items-center gap-space-sm">
                        <div x-show="bigSvg" class="flex items-center gap-1 rounded-lg bg-surface-container-low p-0.5" role="group" aria-label="Zoom">
                            <button type="button" @click="step(0.8)" class="flex h-8 w-8 items-center justify-center rounded-md hover:bg-surface-container" aria-label="Zoom out"><span class="material-symbols-outlined text-[18px]">remove</span></button>
                            <span class="w-12 text-center font-data-tabular text-data-tabular text-secondary" x-text="Math.round(zoom * 100) + '%'"></span>
                            <button type="button" @click="step(1.25)" class="flex h-8 w-8 items-center justify-center rounded-md hover:bg-surface-container" aria-label="Zoom in"><span class="material-symbols-outlined text-[18px]">add</span></button>
                            <button type="button" @click="fit()" class="rounded-md px-2 py-1 font-label-md text-label-md font-medium text-on-surface hover:bg-surface-container">Fit</button>
                        </div>
                        <button type="button" x-show="bigSvg" @click="download()" class="font-label-md text-label-md font-semibold text-primary hover:underline">Download SVG</button><button type="button" @click="big = null" class="flex h-8 w-8 items-center justify-center rounded-full hover:bg-surface-container" aria-label="Close"><span class="material-symbols-outlined text-[20px]">close</span></button></div>
                </div>
                <div x-ref="frame" @wheel.prevent="wheel($event)" @mousedown.prevent="down($event)" @mousemove.window="move($event)" @mouseup.window="drag = null" @dblclick="fit()" :class="drag ? 'cursor-grabbing' : 'cursor-grab'" class="relative mt-space-md min-h-0 flex-1 select-none overflow-hidden rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                    <div x-show="bigSvg" x-html="bigSvg" :style="`transform: translate(${panX}px, ${panY}px) scale(${zoom}); transform-origin: 0 0`" class="h-full [&_svg]:h-full [&_svg]:w-full [&_svg]:!max-w-none"></div>
                    <p x-show="bigSvg" class="pointer-events-none absolute bottom-2 left-1/2 -translate-x-1/2 rounded-full bg-on-surface/70 px-3 py-1 font-body-sm text-[12px] text-surface">Scroll to zoom · drag to move · double-click to fit</p>
                    <p x-show="bigProblem" x-cloak x-text="bigProblem" class="font-body-sm text-body-sm text-rose-600"></p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
