<x-app-layout>
    <x-slot name="title">Project Rubrics</x-slot>

    <div class="mx-auto w-full max-w-4xl px-space-lg py-space-xl">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Super Admin</div>
        <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Project <span class="text-primary">rubrics</span></h1>
        <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">The four software development rubrics, each graded out of 100%. Switch a rubric on to make it available to the panel; switch it off to hide it. Nothing already scored is deleted.</p>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif

        <div class="mt-space-lg space-y-space-md">
            @foreach ($rubrics as $key => $rubric)
                @php $on = in_array($key, $enabled, true); @endphp
                <section class="rounded-xl bg-surface-container-low p-space-md">
                    <div class="flex flex-col justify-between gap-space-sm sm:flex-row sm:items-start">
                        <div>
                            <div class="flex items-center gap-space-sm">
                                <h2 class="font-title-md text-[16px] font-semibold text-on-surface">{{ $rubric['name'] }}</h2>
                                <span class="rounded-full px-2 py-0.5 font-label-sm text-label-sm font-semibold {{ $on ? 'bg-emerald-100 text-emerald-800' : 'bg-surface-container-high text-secondary' }}">{{ $on ? 'On' : 'Off' }}</span>
                            </div>
                            <p class="mt-1 font-body-sm text-body-sm text-secondary">{{ $rubric['summary'] }}</p>
                        </div>
                        <form method="POST" action="{{ route('super-admin.rubrics.toggle', $key) }}">@csrf
                            <button class="rounded-full px-space-md py-1.5 font-label-md text-label-md font-semibold {{ $on ? 'bg-surface-container-high text-on-surface' : 'bg-primary text-on-primary' }}">{{ $on ? 'Switch off' : 'Switch on' }}</button>
                        </form>
                    </div>

                    <details class="mt-space-sm">
                        <summary class="cursor-pointer font-label-md text-label-md font-semibold text-primary">Criteria and deliverables</summary>
                        <table class="mt-space-sm w-full text-left font-body-sm text-body-sm">
                            <thead class="text-secondary"><tr><th class="w-10 py-1">No.</th><th>Criteria</th><th class="w-20 text-right">Weight</th></tr></thead>
                            <tbody class="divide-y divide-outline-variant/40">
                                @foreach ($rubric['criteria'] as $i => $c)
                                    <tr><td class="py-1 text-secondary">{{ $i + 1 }}</td><td class="text-on-surface">{{ $c['label'] }}</td><td class="text-right text-on-surface">{{ $c['weight'] }}%</td></tr>
                                @endforeach
                                <tr class="font-semibold"><td></td><td class="py-1 text-on-surface">Total</td><td class="text-right text-on-surface">{{ collect($rubric['criteria'])->sum('weight') }}%</td></tr>
                            </tbody>
                        </table>
                        <div class="mt-space-sm font-label-md text-label-md font-semibold text-on-surface">Expected deliverables</div>
                        <ul class="mt-1 list-disc pl-5 font-body-sm text-body-sm text-secondary">@foreach ($rubric['deliverables'] as $d)<li>{{ $d }}</li>@endforeach</ul>
                    </details>
                </section>
            @endforeach
        </div>
    </div>
</x-app-layout>
