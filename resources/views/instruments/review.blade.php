@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
    $v = $review?->verification ?? [];
    $verify = \App\Support\InstrumentRubrics::verification($instrument, $review);
    $decided = $review && ($review->reviewed_at || $review->total !== null);
    $reading = $review ? \App\Support\InstrumentRubrics::reading($review->total) : null;
@endphp
<x-app-layout>
    <x-slot name="title">Review · {{ $instrument->title }}</x-slot>

    <div class="mx-auto w-full max-w-5xl px-space-lg py-space-xl">
        <a href="{{ $back }}" class="flex items-center gap-1 font-label-md text-label-md text-secondary hover:text-on-surface"><span class="material-symbols-outlined text-[18px]">arrow_back</span>Back</a>

        <div class="mt-space-sm flex flex-col justify-between gap-space-sm md:flex-row md:items-start">
            <div>
                <h1 class="font-heading text-[26px] font-semibold leading-[1.2] tracking-tight text-on-surface">{{ $instrument->title }}</h1>
                <p class="mt-1 font-body-md text-body-md text-secondary">{{ $instrument->typeLabel() }} · Team {{ $instrument->team->alias }}@if ($instrument->team->project?->title) · {{ $instrument->team->project->title }}@endif</p>
            </div>
            @if ($instrument->isUpload())
                <a href="{{ route('instruments.file', $instrument) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-space-md py-space-xs font-label-md text-label-md font-semibold text-on-primary"><span class="material-symbols-outlined text-[18px]">download</span>Download the file</a>
            @else
                <a href="{{ route('instruments.print', $instrument) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-space-md py-space-xs font-label-md text-label-md font-semibold text-on-primary"><span class="material-symbols-outlined text-[18px]">print</span>Open the form</a>
            @endif
        </div>

        {{-- The adviser's review: what was scored, and what was tested. Read-only. --}}
        <section class="mt-space-lg rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40" aria-labelledby="review-h">
            <div class="flex flex-wrap items-center justify-between gap-space-sm">
                <h2 id="review-h" class="font-heading text-[17px] font-semibold text-on-surface">Adviser's review</h2>
                <span class="rounded-full px-2.5 py-0.5 font-label-sm text-label-sm font-semibold {{ $review?->isApproved() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $review ? $review->label() : 'Not reviewed yet' }}</span>
            </div>

            @if (! $decided)
                <p class="mt-space-xs font-body-md text-body-md text-secondary">The adviser has not scored this form yet.</p>
            @else
                <p class="mt-space-xs font-body-md text-body-md text-on-surface">Scored by <strong>{{ $review->reviewer?->name }}</strong>@if ($review->reviewed_at) {{ $review->reviewed_at->diffForHumans() }}@endif: <strong>{{ $fmt($review->total) }} / {{ array_sum(array_column($criteria, 'max')) }}</strong>{{ $reading ? ' ('.$reading.')' : '' }}</p>

                <div class="mt-space-sm overflow-x-auto">
                    <table class="w-full min-w-[32rem] text-left font-body-md text-body-md">
                        <thead class="font-label-md text-label-md text-secondary"><tr><th class="py-1 pr-2">Criterion</th><th class="px-2 text-right">Score</th><th class="px-2 text-right">Out of</th></tr></thead>
                        <tbody>
                            @foreach ($criteria as $c)
                                <tr class="border-t border-outline-variant/40 align-top">
                                    <td class="py-1.5 pr-2"><div class="font-semibold text-on-surface">{{ $c['label'] }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $c['hint'] }}</div></td>
                                    <td class="px-2 py-1.5 text-right font-semibold">{{ isset($review->scores[$c['key']]) ? $fmt($review->scores[$c['key']]) : '–' }}</td>
                                    <td class="px-2 py-1.5 text-right text-secondary">{{ $c['max'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if (filled($review->remarks))<div class="mt-space-sm rounded-lg bg-surface-container-low p-space-sm font-body-md text-body-md text-on-surface"><strong>Adviser's remarks:</strong> <span class="whitespace-pre-line">{{ $review->remarks }}</span></div>@endif
            @endif

            @if ($items !== [])
                <h3 class="mt-space-md font-label-md text-label-md font-semibold text-on-surface">System testing by the adviser @if ($verify['checked'] > 0)<span class="font-normal text-secondary">· {{ $verify['checked'] }} of {{ $verify['total'] }} checked, {{ $verify['confirmed'] }} confirmed, {{ $verify['not_confirmed'] }} not confirmed</span>@endif</h3>
                <ul class="mt-space-xs divide-y divide-outline-variant/40 font-body-md text-body-md">
                    @foreach ($items as $it)
                        @php($row = $v[$it['key']] ?? [])
                        <li class="flex flex-col justify-between gap-1 py-1.5 md:flex-row md:items-start">
                            <div class="min-w-0"><div class="text-on-surface">{{ $it['label'] }}</div>@if (filled($row['note'] ?? ''))<div class="font-body-sm text-body-sm text-secondary">Adviser: {{ $row['note'] }}</div>@endif</div>
                            <div class="flex shrink-0 items-center gap-space-sm font-label-sm text-label-sm">
                                <span class="text-secondary">Team: {{ $it['recorded'] }}</span>
                                <span class="rounded-full px-2 py-0.5 font-semibold {{ ($row['result'] ?? '') === 'confirmed' ? 'bg-emerald-100 text-emerald-800' : (($row['result'] ?? '') === 'not_confirmed' ? 'bg-rose-100 text-rose-800' : 'bg-surface-container text-secondary') }}">{{ ($row['result'] ?? '') === 'confirmed' ? 'Confirmed' : (($row['result'] ?? '') === 'not_confirmed' ? 'Not confirmed' : 'Not checked') }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-app-layout>
