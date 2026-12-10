<x-app-layout>
    <x-slot name="title">Projects</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="{ creating: false, score: false }">
        <div class="flex flex-wrap items-end justify-between gap-space-md">
            <div>
                <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">{{ $term?->label ?? 'No term is open yet' }}</div>
                <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Projects</h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">Your team's projects. Open one to work on its proposal, submissions, documents and more.</p>
            </div>
            @if ($team)
                <button type="button" @click="creating = ! creating" :aria-expanded="creating" class="inline-flex items-center gap-1.5 rounded-full bg-primary px-space-lg py-2.5 font-label-md text-label-md font-semibold text-on-primary shadow-sm hover:opacity-90">
                    <span class="material-symbols-outlined text-[20px]">add</span>New project
                </button>
            @endif
        </div>

        @if (! $team)
            <div class="mt-space-xl rounded-2xl bg-surface-container-low p-space-lg ring-1 ring-outline-variant/40">
                <p class="font-body-md text-body-md text-on-surface">Create or join a team first. Projects belong to a team.</p>
                <a href="{{ route('student.team.show') }}" class="mt-space-sm inline-flex rounded-full bg-primary px-space-md py-2 font-label-md text-label-md font-semibold text-on-primary hover:opacity-90">Go to My Team</a>
            </div>
        @else
            {{-- New project card: floats over the page like the defense card, with the track chosen up front --}}
            <div x-show="creating" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-start justify-center bg-scrim/30 p-space-md pt-[12vh] backdrop-blur-[2px]" @click.self="creating = false" @keydown.escape.window="creating = false">
                <form @submit.prevent role="dialog" aria-label="New project" x-data="{ track: 'capstone' }" class="w-full max-w-md overflow-hidden rounded-[28px] bg-surface-container-lowest shadow-2xl ring-1 ring-outline-variant/30">
                    <header class="relative overflow-hidden bg-gradient-to-br from-primary via-primary to-primary-container px-space-md pb-space-md pt-space-sm text-on-primary">
                        <div class="pointer-events-none absolute -right-10 -top-12 h-40 w-40 rounded-full bg-white/10 blur-2xl"></div>
                        <div class="relative flex items-center justify-between">
                            <span class="inline-flex items-center rounded-full bg-white/15 px-2.5 py-1 font-label-sm text-label-sm font-semibold uppercase tracking-wider">New project</span>
                            <button type="button" @click="creating = false" class="rounded-full p-1.5 text-on-primary/80 transition hover:bg-white/15 hover:text-on-primary" aria-label="Close"><span class="material-symbols-outlined text-[20px]">close</span></button>
                        </div>
                        <p class="relative mt-space-sm font-heading text-[24px] font-semibold leading-tight tracking-tight">Start a project for Team {{ $team->alias }}</p>
                    </header>
                    <div class="space-y-space-md p-space-md">
                        <div>
                            <label for="new-project-title" class="mb-1 block font-label-sm text-label-sm font-semibold uppercase tracking-wider text-outline">Project title</label>
                            <input id="new-project-title" name="title" maxlength="200" placeholder="e.g. Smart Canteen Queue System" class="w-full rounded-2xl border-0 bg-surface-container-low px-space-md py-2.5 font-body-md text-body-md text-on-surface placeholder:text-outline focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>
                        <div>
                            <span class="mb-1 block font-label-sm text-label-sm font-semibold uppercase tracking-wider text-outline">Defense</span>
                            <input type="hidden" name="track" :value="track">
                            <div class="flex gap-1 rounded-2xl bg-surface-container p-1" role="radiogroup" aria-label="Defense">
                                <button type="button" role="radio" :aria-checked="track === 'capstone'" @click="track = 'capstone'" class="flex flex-1 items-center justify-center gap-1.5 rounded-xl px-3 py-1.5 font-label-md text-label-md transition" :class="track === 'capstone' ? 'bg-surface-container-lowest font-semibold text-primary shadow-sm' : 'text-secondary hover:text-on-surface'"><span class="material-symbols-outlined text-[18px]">menu_book</span>Capstone</button>
                                <button type="button" role="radio" :aria-checked="track === 'system'" @click="track = 'system'" class="flex flex-1 items-center justify-center gap-1.5 rounded-xl px-3 py-1.5 font-label-md text-label-md transition" :class="track === 'system' ? 'bg-surface-container-lowest font-semibold text-primary shadow-sm' : 'text-secondary hover:text-on-surface'"><span class="material-symbols-outlined text-[18px]">terminal</span>System defense</button>
                            </div>
                        </div>
                        <p class="font-body-sm text-body-sm text-secondary">Saving a second project for a team is the next step and is not switched on yet.</p>
                    </div>
                    <footer class="flex items-center justify-end gap-space-sm border-t border-outline-variant/30 px-space-md py-space-sm">
                        <button type="button" @click="creating = false" class="rounded-full px-space-md py-2 font-label-md text-label-md font-semibold text-secondary hover:bg-surface-container">Cancel</button>
                        <button disabled class="inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-primary to-primary-container px-space-lg py-2.5 font-label-md text-label-md font-semibold text-on-primary opacity-50"><span class="material-symbols-outlined text-[18px]">check</span>Create</button>
                    </footer>
                </form>
            </div>

            {{-- Score card: the student's own results, with what each was made of --}}
            <div x-show="score" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-start justify-center overflow-y-auto bg-scrim/30 p-space-md pt-[10vh] backdrop-blur-[2px]" @click.self="score = false" @keydown.escape.window="score = false">
                <div role="dialog" aria-label="Your score" class="w-full max-w-md overflow-hidden rounded-[28px] bg-surface-container-lowest shadow-2xl ring-1 ring-outline-variant/30">
                    <header class="relative overflow-hidden bg-gradient-to-br from-primary via-primary to-primary-container px-space-md pb-space-md pt-space-sm text-on-primary">
                        <div class="pointer-events-none absolute -right-10 -top-12 h-40 w-40 rounded-full bg-white/10 blur-2xl"></div>
                        <div class="relative flex items-center justify-between">
                            <span class="inline-flex items-center rounded-full bg-white/15 px-2.5 py-1 font-label-sm text-label-sm font-semibold uppercase tracking-wider">Score</span>
                            <button type="button" @click="score = false" class="rounded-full p-1.5 text-on-primary/80 transition hover:bg-white/15 hover:text-on-primary" aria-label="Close"><span class="material-symbols-outlined text-[20px]">close</span></button>
                        </div>
                        <p class="relative mt-space-sm font-heading text-[24px] font-semibold leading-tight tracking-tight">Your result for Team {{ $team->alias }}</p>
                    </header>
                    <div class="max-h-[60vh] space-y-space-md overflow-y-auto p-space-md">
                        @forelse ($grades as $g)
                            @php
                                $labels = collect(config('grading.kinds.'.$g->kind.'.parts'))->keyBy('key');
                                $tone = in_array($g->verdict, ['Approved', 'Accepted'], true) ? 'bg-emerald-100 text-emerald-800' : (in_array($g->verdict, ['Approved with Revisions', 'Re-defense'], true) ? 'bg-amber-100 text-amber-900' : 'bg-error-container text-on-error-container');
                            @endphp
                            <section class="rounded-2xl bg-surface-container-low p-space-md">
                                <div class="flex items-start justify-between gap-space-sm">
                                    <div>
                                        <div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">{{ $g->defense->kindLabel() }}</div>
                                        <div class="font-heading text-[30px] font-semibold leading-tight text-on-surface">{{ rtrim(rtrim(number_format((float) $g->total, 2), '0'), '.') }}</div>
                                    </div>
                                    <span class="rounded-full px-3 py-1 font-label-md text-label-md font-semibold {{ $tone }}">{{ $g->verdict }}</span>
                                </div>
                                <dl class="mt-space-sm space-y-1">
                                    @foreach ($g->components as $key => $value)<div class="flex justify-between gap-space-sm font-body-sm text-body-sm"><dt class="text-secondary">{{ $labels[$key]['label'] ?? $key }}</dt><dd class="font-data-tabular text-data-tabular text-on-surface">{{ rtrim(rtrim(number_format((float) $value, 2), '0'), '.') }}</dd></div>@endforeach
                                </dl>
                            </section>
                        @empty
                            <p class="rounded-2xl bg-surface-container-low p-space-lg text-center font-body-md text-body-md text-secondary">No score yet. Your result shows here once the panel has graded your defense.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <ul class="mt-space-lg grid grid-cols-1 gap-space-md md:grid-cols-2 xl:grid-cols-3">
                @forelse ($projects as $project)
                    <li class="flex h-full flex-col rounded-2xl bg-surface-container-lowest p-space-md shadow-sm ring-1 ring-outline-variant/40 transition hover:shadow-md hover:ring-primary/40">
                        <a href="{{ route('student.project.show') }}" class="group block flex-1">
                            <div class="flex items-start justify-between gap-space-sm">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-primary-fixed text-primary"><span class="material-symbols-outlined text-[22px]">folder_open</span></span>
                                <span class="rounded-full bg-surface-container px-2.5 py-1 font-label-sm text-label-sm font-semibold text-secondary">{{ $project->status->label() }}</span>
                            </div>
                            <h2 class="mt-space-sm truncate font-title-md text-[18px] font-semibold text-on-surface group-hover:text-primary">{{ $project->title ?: 'Untitled proposal' }}</h2>
                            <p class="mt-0.5 font-body-sm text-body-sm text-secondary">Team {{ $team->alias }}@if ($project->category) · {{ $project->category }}@endif</p>
                        </a>
                        <div class="mt-space-md flex items-center justify-between gap-space-sm border-t border-outline-variant/30 pt-space-sm">
                            <a href="{{ route('student.project.show') }}" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline">Open project<span class="material-symbols-outlined text-[18px]">arrow_forward</span></a>
                            <button type="button" @click="score = true" class="inline-flex items-center gap-1.5 rounded-full bg-surface-container-low px-3 py-1.5 font-label-md text-label-md font-semibold text-on-surface transition hover:bg-primary-fixed hover:text-primary"><span class="material-symbols-outlined text-[18px]">grading</span>View score @if ($grades->isNotEmpty())<span class="rounded-full bg-primary px-1.5 font-label-sm text-label-sm text-on-primary">{{ $grades->count() }}</span>@endif</button>
                        </div>
                    </li>
                @empty
                    <li class="col-span-full rounded-2xl bg-surface-container-low p-space-lg text-center font-body-md text-body-md text-secondary">No project yet. Use New project to start one.</li>
                @endforelse
            </ul>
        @endif
    </div>
</x-app-layout>
