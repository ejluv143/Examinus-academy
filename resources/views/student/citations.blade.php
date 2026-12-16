<x-app-layout>
    <x-slot name="title">Citation Check</x-slot>

    <div class="relative overflow-hidden">
        <div class="pointer-events-none absolute -right-24 -top-24 h-[26rem] w-[26rem] rounded-full" style="background: radial-gradient(closest-side, color-mix(in srgb, var(--color-primary) 16%, transparent), transparent)"></div>
        <div class="relative mx-auto w-full max-w-4xl px-space-lg py-space-xl" x-data="{ tab: '{{ $errors->has('file') ? 'file' : 'paste' }}', over: false, busy: false, name: '' }">
            <div class="inline-flex items-center gap-2 rounded-full px-3 py-1 font-label-sm text-label-sm font-semibold uppercase tracking-[0.18em]" style="background: color-mix(in srgb, var(--color-primary) 10%, transparent); color: var(--color-primary)"><span class="material-symbols-outlined text-[16px]">fact_check</span>Citation Check</div>
            <h1 class="mt-space-sm max-w-3xl font-heading text-[42px] font-semibold leading-[1.08] tracking-tight text-on-surface">Every reference, checked against <span style="background: linear-gradient(90deg, var(--color-primary-container), var(--color-primary)); -webkit-background-clip: text; background-clip: text; color: transparent">the academic record</span>.</h1>
            <p class="mt-space-sm max-w-2xl font-body-lg text-body-lg text-secondary">Paste your references or upload your list. Each one is looked up, so you can see which are real and whether the details match.</p>

            @if (session('status'))<div class="mt-space-md rounded-xl bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif

            <form x-ref="form" method="POST" action="{{ route('student.citations.store') }}" enctype="multipart/form-data" class="mt-space-lg rounded-[28px] bg-surface-container-lowest p-space-md shadow-md ring-1 ring-outline-variant/40" @submit="busy = true">
                @csrf
                <div class="inline-flex rounded-full bg-surface-container p-1 font-label-md text-label-md font-semibold">
                    <button type="button" @click="tab = 'paste'" :class="tab === 'paste' ? 'bg-primary text-on-primary shadow' : 'text-secondary'" class="rounded-full px-5 py-2 transition">Paste a list</button>
                    <button type="button" @click="tab = 'file'" :class="tab === 'file' ? 'bg-primary text-on-primary shadow' : 'text-secondary'" class="rounded-full px-5 py-2 transition">Upload a file</button>
                </div>

                <div x-show="tab === 'paste'" class="mt-space-md">
                    <label for="list" class="font-heading text-[20px] font-medium text-on-surface">Check references</label>
                    <p class="font-body-sm text-body-sm text-secondary">Paste one reference or a whole list, in any style. BibTeX works too. Up to {{ \App\Services\CitationCheckService::MAX }} at a time.</p>
                    <textarea id="list" name="list" rows="9" :disabled="tab !== 'paste'" placeholder="LeCun, Y., Bengio, Y., & Hinton, G. (2015). Deep learning. Nature, 521(7553), 436–444." class="mt-space-sm w-full rounded-2xl border-0 bg-surface-container-low p-space-md font-mono text-[13px] leading-relaxed text-on-surface ring-1 ring-outline-variant/60 focus:ring-2 focus:ring-primary">{{ old('list') }}</textarea>
                    @error('list')<p role="alert" class="mt-space-xs rounded-xl bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">{{ $message }}</p>@enderror
                </div>

                <div x-show="tab === 'file'" x-cloak class="mt-space-md">
                    <h2 class="font-heading text-[20px] font-medium text-on-surface">Upload your reference list to check it</h2>
                    <p class="font-body-sm text-body-sm text-secondary">A reference list on its own is enough. A full thesis works too: only what follows the “References” heading is read.</p>
                    <label @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent="over = false; $refs.file.files = $event.dataTransfer.files; name = $refs.file.files[0]?.name || ''"
                           class="mt-space-sm flex cursor-pointer flex-col items-center justify-center gap-space-sm rounded-3xl border-2 border-dashed px-space-lg py-space-lg text-center transition" :style="over ? 'border-color: var(--color-primary); background: color-mix(in srgb, var(--color-primary) 8%, transparent)' : 'border-color: color-mix(in srgb, var(--color-primary) 35%, transparent); background: color-mix(in srgb, var(--color-primary) 3%, transparent)'">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl text-on-primary shadow-lg" style="background: linear-gradient(135deg, var(--color-primary), var(--color-primary-container))"><span class="material-symbols-outlined text-[28px]">upload_file</span></span>
                        <span class="font-heading text-[18px] font-medium text-on-surface" x-text="name || 'Drag your reference list here, or choose a file'">Drag your reference list here, or choose a file</span>
                        <span class="font-mono text-[12px] uppercase tracking-[0.18em] text-outline">PDF or DOCX. Up to 400 pages.</span>
                        <span class="inline-flex items-center rounded-full bg-primary px-6 py-2.5 font-label-md text-label-md font-semibold text-on-primary shadow-md">Choose a file</span>
                        <input x-ref="file" type="file" name="file" :disabled="tab !== 'file'" accept=".pdf,.docx" class="sr-only" @change="name = $event.target.files[0]?.name || ''">
                    </label>
                    @error('file')<p role="alert" class="mt-space-xs rounded-xl bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">{{ $message }}</p>@enderror
                </div>

                <div class="mt-space-md flex flex-wrap items-center justify-between gap-space-sm">
                    <p class="flex items-center gap-2 font-body-sm text-body-sm text-secondary"><span class="material-symbols-outlined text-[18px]">lock</span>Only the reference text is sent to OpenAlex. Files are not kept; only the result is saved, for you alone.</p>
                    <button :disabled="busy" class="inline-flex items-center gap-2 rounded-full bg-primary px-7 py-3 font-label-md text-label-md font-semibold text-on-primary shadow-md transition hover:opacity-90 disabled:opacity-60"><span class="material-symbols-outlined text-[20px]" x-text="busy ? 'hourglass_top' : 'fact_check'">fact_check</span><span x-text="busy ? 'Checking…' : 'Check my references'">Check my references</span></button>
                </div>
            </form>

            @if ($recent->isNotEmpty())
                <div class="mt-space-lg">
                    <p class="font-label-md text-label-md font-semibold text-on-surface">Your earlier checks</p>
                    <div class="mt-space-xs flex flex-wrap gap-space-xs">
                        @foreach ($recent as $r)<a href="{{ route('student.citations.show', $r) }}" class="inline-flex max-w-full items-center gap-1.5 rounded-full bg-surface-container-lowest px-4 py-2 font-label-md text-label-md text-on-surface ring-1 ring-outline-variant/60 transition hover:-translate-y-0.5 hover:shadow-md"><span class="material-symbols-outlined text-[16px] text-secondary">history</span><span class="truncate">{{ $r->label }}</span><span class="text-secondary">· {{ $r->created_at->timezone(config('academy.timezone'))->format('j M') }}</span></a>@endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
