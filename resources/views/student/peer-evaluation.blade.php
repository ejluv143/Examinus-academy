@php
    // Without criteria from the coordinator there is one overall rating per member.
    $rows = $criteria ?: [['key' => '', 'label' => null, 'description' => null]];
@endphp

<x-app-layout>
    <x-slot name="title">Peer Evaluation</x-slot>
    <x-project-tabs />

    <div class="mx-auto w-full max-w-3xl px-space-lg py-space-xl">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>Team {{ $team->alias }}</span><span class="h-px w-6 bg-outline-variant"></span><span>Peer evaluation</span></div>

        <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Peer Evaluation</h1>
        <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">{{ $criteria ? 'Rate each of your teammates on every criterion.' : "Rate how much each of your teammates contributed to the team's work." }} You do not rate yourself: your teammates rate you. Your ratings and notes are private: your teammates never see what you gave them, and you do not see what they gave you. Only your adviser and the coordinator read them.</p>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        @if ($locked)
            <div class="mt-space-lg flex items-start gap-space-sm rounded-xl bg-surface-container-low p-space-md"><span class="material-symbols-outlined text-[20px] text-outline">lock</span><p class="font-body-md text-body-md text-secondary">The verdict was issued, so the peer evaluation is closed. These are the ratings you gave.</p></div>
        @endif

        @if ($members->isEmpty())
            <div class="mt-space-xl flex items-start gap-space-sm rounded-xl bg-surface-container-low p-space-md"><span class="material-symbols-outlined text-[20px] text-outline">groups</span><p class="font-body-md text-body-md text-secondary">There are no teammates to rate yet. Come back when other members have joined your team.</p></div>
        @else
        <form method="POST" action="{{ route('student.peer-evaluation.update') }}" class="mt-space-xl">
            @csrf
            @method('PUT')

            <p class="font-body-sm text-body-sm text-secondary">@foreach ($scale as $n => $label)<span class="whitespace-nowrap"><span class="font-semibold text-on-surface">{{ $n }}</span> {{ $label }}</span>@if (! $loop->last) · @endif @endforeach</p>

            <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                @foreach ($members as $m)
                    @php $who = $m->user->name; @endphp
                    <li class="py-space-md">
                        <div @class(['flex flex-col justify-between gap-space-sm sm:flex-row sm:items-center' => ! $criteria])>
                        <div>
                            <div class="font-label-md text-label-md font-semibold text-on-surface">{{ $m->user->name }}</div>
                            <div class="font-body-sm text-body-sm text-secondary">{{ $m->role->label() }}</div>
                        </div>
                        <div @class(['mt-space-sm space-y-space-sm' => $criteria])>
                            @foreach ($rows as $c)
                                @php
                                    $field = $c['key'] === '' ? 'ratings['.$m->id.']' : 'ratings['.$m->id.']['.$c['key'].']';
                                    $value = (int) old($c['key'] === '' ? 'ratings.'.$m->id : 'ratings.'.$m->id.'.'.$c['key'], $given[$m->id][$c['key']] ?? 0);
                                @endphp
                                <div @class(['flex flex-col justify-between gap-space-xs sm:flex-row sm:items-center' => $criteria])>
                                    @if ($c['label'])
                                        <div class="min-w-0"><div class="font-body-md text-body-md text-on-surface">{{ $c['label'] }}</div>@if ($c['description'])<div class="font-body-sm text-body-sm text-secondary">{{ $c['description'] }}</div>@endif</div>
                                    @endif
                                    <fieldset class="flex shrink-0 items-center gap-space-md" @disabled($locked)>
                                        <legend class="sr-only">{{ $c['label'] ? $c['label'].' for '.$who : 'Rating for '.$who }}</legend>
                                        @foreach ($scale as $n => $label)
                                            <label class="flex cursor-pointer items-center gap-1.5 font-body-md text-body-md text-on-surface" title="{{ $label }}"><input type="radio" name="{{ $field }}" value="{{ $n }}" required @checked($value === $n) class="text-primary focus:ring-primary">{{ $n }}</label>
                                        @endforeach
                                    </fieldset>
                                </div>
                            @endforeach
                        </div>
                        </div>
                        <div class="mt-space-sm">
                            <label for="note-{{ $m->id }}" class="font-body-sm text-body-sm text-secondary">Note about {{ $who }} <span class="text-outline">(optional)</span></label>
                            <textarea id="note-{{ $m->id }}" name="notes[{{ $m->id }}]" rows="2" maxlength="{{ $noteMax }}" @disabled($locked) placeholder="What went well, or what could improve" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-70">{{ old('notes.'.$m->id, $notes[$m->id] ?? '') }}</textarea>
                        </div>
                    </li>
                @endforeach
            </ul>

            @unless ($locked)
                <div class="mt-space-lg flex flex-wrap items-center gap-space-md">
                    <button class="rounded-full bg-primary px-space-lg py-2 font-label-md text-label-md font-semibold text-on-primary hover:opacity-90">{{ $given ? 'Save changes' : 'Submit ratings' }}</button>
                    <span class="font-body-sm text-body-sm text-outline">You can change your ratings and notes until the verdict is issued.</span>
                </div>
            @endunless
        </form>
        @endif
    </div>
</x-app-layout>
