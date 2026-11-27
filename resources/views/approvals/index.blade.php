@php
    $tone = ['Approved' => 'bg-emerald-500', 'Ready to complete' => 'bg-blue-500', 'Revisions open' => 'bg-rose-500', 'Awaiting signatures' => 'bg-amber-500', 'Not eligible' => 'bg-outline'];
@endphp

<x-app-layout>
    <x-slot name="title">Approvals</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>Approval sheets</span><span class="h-px w-6 bg-outline-variant"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span></div>

        <div class="mt-space-sm flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Approvals and <span class="text-primary">signatures</span></h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">After a defense's verdict, its Research Approval Sheet is signed on paper. Record each signature here, check that the team uploaded the signed scan and that revisions are cleared, then complete the approval.</p>
            </div>
            <dl class="flex gap-space-lg">
                <div><dt class="font-label-sm text-label-sm text-outline">Awaiting</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface">{{ $waiting }}</dd></div>
                <div><dt class="font-label-sm text-label-sm text-outline">Ready</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface">{{ $ready }}</dd></div>
                <div><dt class="font-label-sm text-label-sm text-outline">Approved</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface">{{ $complete }}</dd></div>
            </dl>
        </div>

        @unless ($term)
            <div class="mt-space-xl rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet.</div>
        @elseif ($rows->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">Nothing to approve yet. A defense appears here once its panel chair issues the verdict in Evaluations.</p>
        @else
            <ul class="mt-space-xl divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                @foreach ($rows as $r)
                    @php $d = $r['defense']; $s = $r['state']; $verdicts = $d->grades->pluck('verdict')->unique()->implode(', '); @endphp
                    <li>
                        <a href="{{ route('approvals.show', $d) }}" class="group grid grid-cols-1 items-center gap-x-space-lg gap-y-space-xs py-space-md transition-colors hover:bg-surface-container-low/60 md:grid-cols-12">
                            <div class="md:col-span-3"><div class="font-label-md text-label-md font-semibold text-on-surface group-hover:text-primary">Team {{ $d->team->alias }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $d->kindLabel() }} · {{ $d->scheduled_at->format('M j, Y') }}</div></div>
                            <div class="md:col-span-3 font-body-sm text-body-sm text-secondary">Verdict: <span class="font-semibold text-on-surface">{{ $verdicts }}</span></div>
                            <div class="md:col-span-4 font-body-sm text-body-sm text-secondary">
                                @if ($s['eligible'])
                                    {{ $s['signed'] }} of {{ $s['total'] }} signed · {{ $s['scan'] ? $s['scanCode'].' uploaded' : $s['scanCode'].' not uploaded' }}@if ($s['open']) · {{ $s['open'] }} {{ str('revision')->plural($s['open']) }} open @endif
                                @else {{ $s['reason'] }} @endif
                            </div>
                            <div class="flex items-center justify-between md:col-span-2 md:justify-end md:gap-space-sm"><span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-on-surface"><span class="h-2 w-2 rounded-full {{ $tone[$s['state']] }}"></span>{{ $s['state'] }}</span><span class="material-symbols-outlined text-[18px] text-outline opacity-0 transition-opacity group-hover:opacity-100">arrow_forward</span></div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endunless
    </div>
</x-app-layout>
