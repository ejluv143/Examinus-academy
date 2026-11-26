@php
    use App\Enums\ProjectStatus;
    $v = fn ($field) => old($field, $project->{$field} instanceof \BackedEnum ? $project->{$field}->value : $project->{$field});
    $adviserId = old('adviser_id', $adviser?->id);
    $checks = [
        ['label' => 'At least '.$minMembers.' team members', 'ok' => $memberCount >= $minMembers],
        ['label' => 'Title, category, scope, limitations and plan filled in', 'ok' => $project->isComplete()],
        ['label' => 'Adviser chosen', 'ok' => $adviser !== null],
    ];
    $locked = ! $project->status->isEditable();
@endphp

<x-app-layout>
    <x-slot name="title">Proposal</x-slot>

    <div class="mx-auto w-full max-w-6xl space-y-space-lg p-space-lg">
        <div class="flex flex-col justify-between gap-space-sm md:flex-row md:items-end">
            <div>
                <div class="mb-1 flex items-center gap-space-xs font-label-sm text-label-sm text-outline">
                    <a href="{{ route('student.dashboard') }}" class="hover:text-primary">Dashboard</a>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <span class="font-semibold text-on-surface">Proposal</span>
                </div>
                <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">Project Proposal</h1>
                <p class="mt-0.5 font-body-md text-body-md text-secondary">Team <strong class="text-on-surface">{{ $team->alias }}</strong>@if ($project->code) · <span class="font-data-tabular text-data-tabular font-bold text-primary">{{ $project->code }}</span>@endif</p>
            </div>
            <span @class(['self-start rounded-full px-3 py-1 font-label-md text-label-md font-semibold', 'bg-secondary-container text-on-secondary-container' => $project->status === ProjectStatus::Draft, 'bg-primary-fixed text-on-primary-fixed' => $project->status !== ProjectStatus::Draft])>{{ $project->status->label() }}</span>
        </div>

        @if (session('status'))
            <div class="rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        @if ($locked)
            <div class="flex items-start gap-space-sm rounded-lg bg-surface-container px-space-md py-space-sm font-body-md text-body-md text-on-surface-variant"><span class="material-symbols-outlined text-[20px] text-primary">lock</span><span>This proposal was submitted on {{ $project->submitted_at?->format('M j, Y') }} and is read-only while your adviser reviews it.</span></div>
        @endif

        <div class="grid grid-cols-1 items-start gap-space-lg lg:grid-cols-12">
            <form method="POST" action="{{ route('student.project.update') }}" class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm lg:col-span-8">
                @csrf @method('PUT')
                <fieldset @disabled(! $canEdit) class="space-y-space-md">
                    <div>
                        <label for="title" class="font-label-md text-label-md font-semibold text-on-surface">Project title</label>
                        <input id="title" name="title" value="{{ $v('title') }}" maxlength="255" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-70">
                    </div>
                    <div>
                        <label for="category" class="font-label-md text-label-md font-semibold text-on-surface">Category</label>
                        <select id="category" name="category" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-70">
                            <option value="">Choose a category</option>
                            @foreach ($categories as $c)<option value="{{ $c->value }}" @selected($v('category') === $c->value)>{{ $c->label() }}</option>@endforeach
                        </select>
                    </div>
                    @foreach ([['scope', 'Scope of the study', 4, 'What the project covers.'], ['limitations', 'Limitations of the study', 4, 'What it does not cover.'], ['plan', 'Design and development plan', 6, 'Program, software and hardware specifications, and how you will build it.']] as [$name, $label, $rows, $hint])
                        <div>
                            <label for="{{ $name }}" class="font-label-md text-label-md font-semibold text-on-surface">{{ $label }}</label>
                            <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-70">{{ $v($name) }}</textarea>
                            <p class="mt-1 font-body-sm text-body-sm text-outline">{{ $hint }}</p>
                        </div>
                    @endforeach
                    <div>
                        <label for="adviser_id" class="font-label-md text-label-md font-semibold text-on-surface">Adviser</label>
                        <select id="adviser_id" name="adviser_id" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-70">
                            <option value="">Choose an adviser</option>
                            @foreach ($faculty as $f)<option value="{{ $f->id }}" @selected((string) $adviserId === (string) $f->id)>{{ $f->name }}</option>@endforeach
                        </select>
                        @if ($faculty->isEmpty())<p class="mt-1 font-body-sm text-body-sm text-amber-700">No faculty accounts exist yet. Ask your coordinator.</p>@endif
                    </div>
                </fieldset>

                @if ($canEdit)
                    <div class="flex justify-end"><button class="rounded-lg bg-surface-container px-space-lg py-space-sm font-label-md text-label-md font-semibold text-on-surface transition-colors hover:bg-surface-container-high">Save draft</button></div>
                @endif
            </form>

            <div class="space-y-space-lg lg:col-span-4">
                <div class="space-y-space-sm rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <h2 class="font-title-md text-title-md text-on-surface">Before you submit</h2>
                    <ul class="space-y-space-xs">
                        @foreach ($checks as $c)
                            <li class="flex items-center gap-space-sm font-body-md text-body-md"><span class="material-symbols-outlined text-[20px] {{ $c['ok'] ? 'text-primary' : 'text-outline' }}">{{ $c['ok'] ? 'check_circle' : 'radio_button_unchecked' }}</span><span class="{{ $c['ok'] ? 'text-on-surface-variant' : 'text-on-surface' }}">{{ $c['label'] }}</span></li>
                        @endforeach
                    </ul>
                    <p class="font-body-sm text-body-sm text-outline">Save your draft first: the checks read what is saved.</p>

                    @if ($canSubmit)
                        <form method="POST" action="{{ route('student.project.submit') }}" class="pt-space-xs">
                            @csrf
                            <button @disabled(! collect($checks)->every(fn ($c) => $c['ok'])) class="w-full rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-semibold text-on-primary shadow-sm transition-colors hover:bg-primary disabled:cursor-not-allowed disabled:opacity-50">Submit proposal</button>
                        </form>
                    @elseif (! $locked)
                        <p class="rounded-lg bg-surface-container-low px-space-sm py-space-xs font-body-sm text-body-sm text-on-surface-variant">Only your team's Project Manager can submit.</p>
                    @endif
                </div>

                <div class="space-y-space-sm rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <h2 class="font-title-md text-title-md text-on-surface">Team</h2>
                    <ul class="space-y-1.5">
                        @foreach ($team->activeMembers as $m)
                            <li class="flex items-center justify-between font-body-sm text-body-sm"><span class="text-on-surface">{{ $m->user->name }}</span><span class="text-secondary">{{ $m->role->label() }}</span></li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
