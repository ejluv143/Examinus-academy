<x-app-layout>
    <x-slot name="title">Peer Evaluation</x-slot>

    <div class="mx-auto w-full max-w-3xl px-space-lg py-space-xl">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>Team {{ $team->alias }}</span><span class="h-px w-6 bg-outline-variant"></span><span>Peer evaluation</span></div>

        <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Peer Evaluation</h1>
        <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">Rate how much each of your teammates contributed to the team's work. You do not rate yourself: your teammates rate you. Your ratings are private: your teammates never see what you gave them, and you do not see what they gave you. Only your adviser and the coordinator read them.</p>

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
                    @php $value = (int) old('ratings.'.$m->id, $given[$m->id] ?? 0); @endphp
                    <li class="flex flex-col justify-between gap-space-sm py-space-md sm:flex-row sm:items-center">
                        <div>
                            <div class="font-label-md text-label-md font-semibold text-on-surface">{{ $m->user->name }}</div>
                            <div class="font-body-sm text-body-sm text-secondary">{{ $m->role->label() }}</div>
                        </div>
                        <fieldset class="flex items-center gap-space-md" @disabled($locked)>
                            <legend class="sr-only">Rating for {{ $m->user->name }}</legend>
                            @foreach ($scale as $n => $label)
                                <label class="flex cursor-pointer items-center gap-1.5 font-body-md text-body-md text-on-surface" title="{{ $label }}"><input type="radio" name="ratings[{{ $m->id }}]" value="{{ $n }}" required @checked($value === $n) class="text-primary focus:ring-primary">{{ $n }}</label>
                            @endforeach
                        </fieldset>
                    </li>
                @endforeach
            </ul>

            @unless ($locked)
                <div class="mt-space-lg flex flex-wrap items-center gap-space-md">
                    <button class="rounded-full bg-primary px-space-lg py-2 font-label-md text-label-md font-semibold text-on-primary hover:opacity-90">{{ $given ? 'Save changes' : 'Submit ratings' }}</button>
                    <span class="font-body-sm text-body-sm text-outline">You can change your ratings until the verdict is issued.</span>
                </div>
            @endunless
        </form>
        @endif
    </div>
</x-app-layout>
