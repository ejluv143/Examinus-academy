@php
    $tone = ['Approved' => 'bg-emerald-500', 'Ready to complete' => 'bg-blue-500', 'Revisions open' => 'bg-rose-500', 'Awaiting signatures' => 'bg-amber-500', 'Not eligible' => 'bg-outline'];
@endphp

<x-app-layout>
    <x-slot name="title">Approvals</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary via-primary to-primary-container p-space-lg text-on-primary shadow-sm">
            <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 h-60 w-60 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative">
                <div class="flex flex-wrap items-center gap-x-space-sm font-label-sm text-label-sm uppercase tracking-[0.16em] text-on-primary/80"><span>Approval sheets</span><span class="h-px w-6 bg-on-primary/40"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span></div>
                <h1 class="mt-space-sm font-heading text-[32px] font-semibold leading-[1.15] tracking-tight">Approvals and signatures</h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-on-primary/90">After a defense's verdict, its Research Approval Sheet is signed on paper. Record each signature here, check that the team uploaded the signed scan and that revisions are cleared, then complete the approval.</p>
            </div>
            <dl class="relative mt-space-lg grid grid-cols-3 gap-space-sm">
                @foreach ([[$waiting, 'Awaiting', 'draw'], [$ready, 'Ready', 'pending_actions'], [$complete, 'Approved', 'verified']] as [$n, $label, $icon])
                    <div class="rounded-2xl bg-white/12 p-space-md ring-1 ring-white/20 backdrop-blur">
                        <div class="flex items-center justify-between"><dd class="font-heading text-[30px] font-semibold leading-none tracking-tight">{{ $n }}</dd><span class="material-symbols-outlined text-[24px] text-on-primary/70">{{ $icon }}</span></div>
                        <dt class="mt-space-sm font-label-md text-label-md font-semibold">{{ $label }}</dt>
                    </div>
                @endforeach
            </dl>
        </header>

        @unless ($term)
            <div class="mt-space-xl rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet.</div>
        @elseif ($rows->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">Nothing to approve yet. A defense appears here once its panel chair issues the verdict in Evaluations.</p>
        @else
            <ul class="mt-space-lg grid grid-cols-1 gap-space-md md:grid-cols-2">
                @foreach ($rows as $r)
                    @php
                        $d = $r['defense']; $s = $r['state']; $verdicts = $d->grades->pluck('verdict')->unique()->implode(', ');
                        $pct = $s['eligible'] && $s['total'] ? (int) round($s['signed'] / $s['total'] * 100) : 0;
                    @endphp
                    <li>
                        <a href="{{ route('approvals.show', $d) }}" class="group relative block h-full overflow-hidden rounded-2xl bg-surface-container-lowest p-space-md pt-space-lg ring-1 ring-outline-variant/40 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-primary/50">
                            <span class="absolute inset-x-0 top-0 h-1.5 {{ $tone[$s['state']] }}"></span>
                            <div class="flex items-start justify-between gap-space-sm">
                                <div class="min-w-0">
                                    <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">{{ $d->kindLabel() }} · {{ $d->scheduled_at->format('M j, Y') }}</div>
                                    <div class="mt-0.5 font-title-md text-[17px] font-semibold leading-snug text-on-surface transition-colors group-hover:text-primary">Team {{ $d->team->alias }}</div>
                                    <div class="font-body-sm text-body-sm text-secondary">Verdict: <span class="font-semibold text-on-surface">{{ $verdicts }}</span></div>
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 font-label-sm text-label-sm font-semibold ring-1 ring-outline-variant/60"><span class="h-2 w-2 rounded-full {{ $tone[$s['state']] }}"></span>{{ $s['state'] }}</span>
                            </div>
                            <div class="mt-space-md border-t border-outline-variant/40 pt-space-sm font-body-sm text-body-sm text-secondary">
                                @if ($s['eligible'])
                                    <div class="flex justify-between"><span>{{ $s['signed'] }} of {{ $s['total'] }} signed</span><span>{{ $s['scan'] ? $s['scanCode'].' uploaded' : $s['scanCode'].' not uploaded' }}@if ($s['open']) · {{ $s['open'] }} {{ str('revision')->plural($s['open']) }} open @endif</span></div>
                                    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-surface-container-high"><div class="h-full rounded-full {{ $s['complete'] ? 'bg-emerald-500' : 'bg-primary' }}" style="width: {{ $pct }}%"></div></div>
                                @else {{ $s['reason'] }} @endif
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endunless
    </div>
</x-app-layout>
