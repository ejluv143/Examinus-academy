<x-app-layout>
    <x-slot name="title">Evaluation</x-slot>
    <x-project-tabs />

    @if ($defense)
        @if ($defenses->count() > 1)
            <div class="mx-auto w-full max-w-5xl px-space-lg pt-space-lg">
                <nav aria-label="Defenses" class="flex flex-wrap gap-space-xs">
                    @foreach ($defenses as $d)
                        <a href="{{ route('student.evaluation.show', $d) }}" @if ($d->id === $defense->id) aria-current="page" @endif class="rounded-full px-3 py-1.5 font-label-md text-label-md font-semibold ring-1 transition-colors {{ $d->id === $defense->id ? 'bg-primary-container text-on-primary ring-primary-container' : 'bg-surface-container-lowest text-on-surface ring-outline-variant/60 hover:bg-surface-container-low' }}">{{ $d->kindLabel() }} · {{ $d->scheduled_at->format('M j, Y') }}</a>
                    @endforeach
                </nav>
            </div>
        @endif
        @include('evaluations._sheet', ['embed' => false])
    @else
        <div class="mx-auto w-full max-w-5xl px-space-lg py-space-lg">
            <div class="rounded-3xl bg-surface-container-low p-space-lg text-center font-body-md text-body-md text-secondary">No evaluation yet. The panel's scores and revision comments show here, read-only, once the chair issues the verdict for your defense.</div>
        </div>
    @endif
</x-app-layout>
