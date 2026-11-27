@php
    use App\Enums\ProjectStatus;
    use App\Models\Team;

    $first = explode(' ', trim(auth()->user()->name))[0];
    $stages = [
        ['Draft', ProjectStatus::Draft, 'edit_note'],
        ['Submitted', ProjectStatus::Proposed, 'send'],
        ['Adviser review', ProjectStatus::ApprovedByAdviser, 'rate_review'],
    ];
    $reached = match ($project?->status) {
        ProjectStatus::Draft, null => 0,
        ProjectStatus::Proposed => 1,
        ProjectStatus::RevisionRequested => 1,
        ProjectStatus::ApprovedByAdviser => 2,
    };
    $doneCount = collect($steps)->where('done', true)->count();
@endphp

<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    <div class="mx-auto w-full max-w-7xl space-y-space-lg p-space-lg">

        @if (session('status'))
            <div class="rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>
        @endif

        {{-- Greeting --}}
        <div class="flex flex-col justify-between gap-space-md lg:flex-row lg:items-center">
            <div>
                <div class="mb-1 flex items-center gap-space-xs">
                    <span class="font-label-sm text-label-sm font-semibold uppercase tracking-wider text-primary">Student</span>
                    <span class="h-1 w-1 rounded-full bg-outline"></span>
                    <span class="font-label-sm text-label-sm text-secondary">School of Information Technology</span>
                </div>
                <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">Hello, {{ $first }}</h1>
                <p class="mt-0.5 font-body-md text-body-md text-secondary">{{ $term?->label ?? 'No term is open yet' }} · {{ auth()->user()->student_no ? 'Student no. '.auth()->user()->student_no : 'Student' }}</p>
            </div>
            @if ($next)
                <a href="{{ $next['href'] }}" class="inline-flex items-center gap-space-xs self-start rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md text-on-primary shadow-md transition-all hover:bg-primary lg:self-center">
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span><span>Next: {{ $next['label'] }}</span>
                </a>
            @endif
        </div>

        @unless ($term)
            <div class="rounded-xl bg-amber-50 p-space-md ring-1 ring-amber-200">
                <p class="font-title-md text-title-md text-amber-900">No term is open yet</p>
                <p class="font-body-md text-body-md text-amber-900/80">Your coordinator opens a term before teams can be created. Check back soon.</p>
            </div>
        @endunless

        {{-- Summary cards: real data only --}}
        <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('student.team.show') }}" class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-shadow hover:shadow-md">
                <div class="flex items-start justify-between"><span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Team</span><div class="flex h-7 w-7 items-center justify-center rounded-lg bg-primary-fixed/40 text-primary"><span class="material-symbols-outlined text-[16px]">groups</span></div></div>
                <div class="mt-2">
                    <div class="font-headline-sm text-headline-sm font-bold text-on-surface">{{ $team?->alias ?? 'No team yet' }}</div>
                    <div class="mt-1 font-body-sm text-body-sm text-secondary">{{ $team ? $memberCount.' of '.Team::MAX_MEMBERS.' members' : 'Create or join one' }}</div>
                </div>
                @if ($team)<div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-surface-container"><div class="h-1.5 rounded-full bg-primary" style="width: {{ $memberCount / Team::MAX_MEMBERS * 100 }}%"></div></div>@endif
            </a>
            <a href="{{ route('student.project.show') }}" class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-shadow hover:shadow-md">
                <div class="flex items-start justify-between"><span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Proposal</span><div class="flex h-7 w-7 items-center justify-center rounded-lg bg-surface-container-high text-tertiary"><span class="material-symbols-outlined text-[16px]">description</span></div></div>
                <div class="mt-2">
                    <div class="font-headline-sm text-headline-sm font-bold text-on-surface">{{ $project?->status->label() ?? 'Not started' }}</div>
                    <div class="mt-1 line-clamp-1 font-body-sm text-body-sm text-secondary">{{ $project?->title ?: 'No title yet' }}</div>
                </div>
            </a>
            <div class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <div class="flex items-start justify-between"><span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Adviser</span><div class="flex h-7 w-7 items-center justify-center rounded-lg bg-secondary-container text-on-secondary-container"><span class="material-symbols-outlined text-[16px]">supervisor_account</span></div></div>
                <div class="mt-2">
                    <div class="font-headline-sm text-headline-sm font-bold text-on-surface">{{ $adviser?->name ?? 'Not chosen' }}</div>
                    <div class="mt-1 font-body-sm text-body-sm text-secondary">{{ $adviser ? 'Faculty adviser' : 'Pick one in your proposal' }}</div>
                </div>
            </div>
            <div class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <div class="flex items-start justify-between"><span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Progress</span><div class="flex h-7 w-7 items-center justify-center rounded-lg bg-surface-container-high text-primary"><span class="material-symbols-outlined text-[16px]">task_alt</span></div></div>
                <div class="mt-2">
                    <div class="font-display-lg text-display-lg font-bold leading-none text-on-surface">{{ $doneCount }}<span class="font-title-md text-title-md font-normal text-secondary"> / {{ count($steps) }}</span></div>
                    <div class="mt-1 font-body-sm text-body-sm text-secondary">first steps done</div>
                </div>
            </div>
        </div>

        @foreach ($defenses as $d)
            <div class="flex flex-col justify-between gap-space-sm rounded-xl bg-primary-fixed/40 p-space-md ring-1 ring-primary/20 md:flex-row md:items-center">
                <div class="flex items-start gap-space-sm">
                    <span class="material-symbols-outlined mt-0.5 text-[22px] text-primary">event</span>
                    <div>
                        <div class="font-label-md text-label-md font-semibold text-on-surface">Your {{ strtolower($d->kindLabel()) }}</div>
                        <div class="font-body-md text-body-md text-on-surface">{{ $d->scheduled_at->format('l, M j, Y · g:i A') }} · {{ $d->venue }}</div>
                    </div>
                </div>
                <div class="font-body-sm text-body-sm text-secondary md:text-right">
                    @if ($d->panel->isEmpty())Panel to be announced @else Panel: {{ $d->panel->map(fn ($m) => $m->user->name)->implode(', ') }} @endif
                </div>
            </div>
        @endforeach

        @foreach ($approvals as $a)
            <div class="flex items-start gap-space-sm rounded-xl bg-emerald-50 p-space-md ring-1 ring-emerald-200">
                <span class="material-symbols-outlined mt-0.5 text-[22px] text-emerald-700">verified</span>
                <div><div class="font-label-md text-label-md font-semibold text-emerald-900">Research Approval Sheet complete · {{ $a->defense->kindLabel() }}</div><div class="font-body-sm text-body-sm text-emerald-800">All signatures were recorded on {{ $a->completed_at->format('M j, Y') }}.</div></div>
            </div>
        @endforeach

        @foreach ($grades as $g)
            @php
                $labels = collect(config('grading.kinds.'.$g->kind.'.parts'))->keyBy('key');
                $tone = in_array($g->verdict, ['Approved', 'Accepted'], true) ? 'bg-emerald-100 text-emerald-800' : (in_array($g->verdict, ['Approved with Revisions', 'Re-defense'], true) ? 'bg-amber-100 text-amber-900' : 'bg-error-container text-on-error-container');
            @endphp
            <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-space-sm">
                    <div><div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Your result · {{ $g->defense->kindLabel() }}</div><div class="font-heading text-[28px] font-semibold leading-tight text-on-surface">{{ rtrim(rtrim(number_format($g->total, 2), '0'), '.') }}<span class="font-body-md text-body-md font-normal text-secondary"> / 100</span></div></div>
                    <span class="rounded-full px-3 py-1 font-label-md text-label-md font-semibold {{ $tone }}">{{ $g->verdict }}</span>
                </div>
                <dl class="mt-space-sm grid grid-cols-1 gap-x-space-lg gap-y-1 sm:grid-cols-3">
                    @foreach ($g->components as $key => $value)<div class="flex justify-between gap-space-sm font-body-sm text-body-sm"><dt class="text-secondary">{{ $labels[$key]['label'] ?? $key }}</dt><dd class="font-data-tabular text-data-tabular text-on-surface">{{ rtrim(rtrim(number_format($value, 2), '0'), '.') }} / {{ $labels[$key]['max'] ?? '' }}</dd></div>@endforeach
                </dl>
            </div>
        @endforeach

        <div class="grid grid-cols-1 items-start gap-space-lg lg:grid-cols-12">

            {{-- Next steps --}}
            <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm lg:col-span-7">
                <div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Your First Steps</h2>
                    <p class="font-body-sm text-body-sm text-secondary">What the guidelines ask for before your proposal can be reviewed.</p>
                </div>
                <ol class="space-y-space-xs">
                    @foreach ($steps as $i => $step)
                        <li>
                            <a href="{{ $step['href'] }}" class="flex items-center gap-space-sm rounded-lg p-space-sm transition-colors hover:bg-surface-container-low {{ $step['done'] ? '' : ($next === $step ? 'bg-primary-fixed/30' : '') }}">
                                <span @class(['flex h-7 w-7 shrink-0 items-center justify-center rounded-full', 'bg-primary text-on-primary' => $step['done'], 'bg-surface-container-high text-secondary' => ! $step['done']])>
                                    <span class="material-symbols-outlined text-[16px]">{{ $step['done'] ? 'check' : 'radio_button_unchecked' }}</span>
                                </span>
                                <span @class(['flex-1 font-body-md text-body-md', 'text-on-surface-variant line-through' => $step['done'], 'font-semibold text-on-surface' => $next === $step, 'text-on-surface' => ! $step['done'] && $next !== $step])>{{ $i + 1 }}. {{ $step['label'] }}</span>
                                @if ($next === $step)<span class="rounded-full bg-primary-container px-2 py-0.5 font-label-sm text-label-sm font-bold uppercase text-on-primary">Next</span>@endif
                            </a>
                        </li>
                    @endforeach
                </ol>
            </div>

            {{-- Team and status --}}
            <div class="space-y-space-lg lg:col-span-5">
                <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Proposal Status</h2>
                    <div class="flex items-center">
                        @foreach ($stages as $i => [$label, $status, $icon])
                            <div class="flex flex-1 flex-col items-center gap-1 text-center">
                                <span @class(['flex h-9 w-9 items-center justify-center rounded-full', 'bg-primary text-on-primary' => $i <= $reached && $project, 'bg-surface-container-high text-secondary' => ! ($i <= $reached && $project)])><span class="material-symbols-outlined text-[18px]">{{ $icon }}</span></span>
                                <span class="font-label-sm text-label-sm {{ $i <= $reached && $project ? 'font-semibold text-on-surface' : 'text-outline' }}">{{ $label }}</span>
                            </div>
                            @if (! $loop->last)<div class="mb-5 h-0.5 flex-1 {{ $i < $reached && $project ? 'bg-primary' : 'bg-surface-container-high' }}"></div>@endif
                        @endforeach
                    </div>
                    @if ($project?->code)
                        <p class="font-body-sm text-body-sm text-secondary">Project code <span class="font-data-tabular text-data-tabular font-bold text-primary">{{ $project->code }}</span>, submitted {{ $project->submitted_at->diffForHumans() }}.</p>
                    @endif
                </div>

                <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex items-center justify-between"><h2 class="font-headline-sm text-headline-sm text-on-surface">Your Team</h2>@if ($team)<a href="{{ route('student.team.show') }}" class="font-label-sm text-label-sm font-semibold text-primary hover:underline">Manage</a>@endif</div>
                    @if ($team)
                        <ul class="space-y-space-xs">
                            @foreach ($team->activeMembers as $m)
                                <li class="flex items-center gap-space-sm rounded-lg bg-surface-container-low p-space-sm">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-fixed font-label-md text-label-md font-semibold text-on-primary-fixed-variant">{{ mb_strtoupper(mb_substr($m->user->name, 0, 1)) }}</span>
                                    <div class="flex-1"><div class="font-label-md text-label-md font-semibold text-on-surface">{{ $m->user->name }}{{ $m->user_id === auth()->id() ? ' (you)' : '' }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $m->role->label() }}</div></div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="font-body-md text-body-md text-secondary">You are not in a team yet. A team has up to {{ Team::MAX_MEMBERS }} students, one role each.</p>
                        <a href="{{ route('student.team.show') }}" class="inline-flex items-center gap-1 rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container-high"><span class="material-symbols-outlined text-[18px]">group_add</span>Create or join a team</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
