<x-app-layout>
    <x-slot name="title">Scope Check</x-slot>

    <div class="relative overflow-hidden">
        <div class="pointer-events-none absolute -right-24 -top-24 h-[26rem] w-[26rem] rounded-full" style="background: radial-gradient(closest-side, color-mix(in srgb, var(--color-primary) 16%, transparent), transparent)"></div>
        <div class="relative mx-auto w-full max-w-4xl px-space-lg py-space-xl" x-data="{ over: false, busy: false, name: '', pick(f) { if (! f) return; this.name = f.name; this.busy = true; this.$nextTick(() => this.$refs.form.submit()); } }">
            <div class="inline-flex items-center gap-2 rounded-full px-3 py-1 font-label-sm text-label-sm font-semibold uppercase tracking-[0.18em]" style="background: color-mix(in srgb, var(--color-primary) 10%, transparent); color: var(--color-primary)"><span class="material-symbols-outlined text-[16px]">crop_free</span>Scope Check</div>
            <h1 class="mt-space-sm max-w-2xl font-heading text-[42px] font-semibold leading-[1.08] tracking-tight text-on-surface">See where your proposal's aims and plan <span style="background: linear-gradient(90deg, var(--color-primary-container), var(--color-primary)); -webkit-background-clip: text; background-clip: text; color: transparent">sit apart</span></h1>
            <p class="mt-space-sm max-w-2xl font-body-lg text-body-lg text-secondary">Upload your research proposal. Scope Check reads its questions and its plan.</p>

            @if (session('status'))<div class="mt-space-md rounded-xl bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif

            <form x-ref="form" method="POST" action="{{ route('student.scope.store') }}" enctype="multipart/form-data" class="mt-space-lg">
                @csrf
                <label @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent="over = false; $refs.file.files = $event.dataTransfer.files; pick($refs.file.files[0])"
                       class="relative flex cursor-pointer flex-col items-center justify-center gap-space-sm rounded-[28px] border-2 border-dashed px-space-lg py-space-xl text-center transition"
                       :class="over ? 'scale-[1.01]' : ''" :style="over ? 'border-color: var(--color-primary); background: color-mix(in srgb, var(--color-primary) 8%, transparent)' : 'border-color: color-mix(in srgb, var(--color-primary) 35%, transparent); background: color-mix(in srgb, var(--color-primary) 3%, transparent)'">
                    <span class="flex h-16 w-16 items-center justify-center rounded-2xl text-on-primary shadow-lg" style="background: linear-gradient(135deg, var(--color-primary), var(--color-primary-container))"><span class="material-symbols-outlined text-[32px]" x-text="busy ? 'hourglass_top' : 'upload_file'">upload_file</span></span>
                    <span class="font-heading text-[20px] font-medium text-on-surface" x-text="busy ? 'Reading ' + name + '…' : 'Drag your proposal here, or choose a file'">Drag your proposal here, or choose a file</span>
                    <span class="font-mono text-[12px] uppercase tracking-[0.18em] text-outline">PDF or DOCX. Up to 400 pages.</span>
                    <span class="mt-1 inline-flex items-center rounded-full bg-primary px-6 py-2.5 font-label-md text-label-md font-semibold text-on-primary shadow-md transition hover:opacity-90" x-show="! busy">Choose a file</span>
                    <input x-ref="file" type="file" name="proposal" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="sr-only" @change="pick($event.target.files[0])">
                </label>
                @error('proposal')<p role="alert" class="mt-space-sm rounded-xl bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">{{ $message }}</p>@enderror
                <p class="mt-space-sm flex items-center gap-2 font-body-sm text-body-sm text-secondary"><span class="material-symbols-outlined text-[18px]">lock</span>Your file is read on this server and is not kept. Only the result is saved, and only you can see it.</p>
            </form>

            @if ($recent->isNotEmpty())
                <div class="mt-space-lg">
                    <p class="font-label-md text-label-md font-semibold text-on-surface">Your earlier checks</p>
                    <div class="mt-space-xs flex flex-wrap gap-space-xs">
                        @foreach ($recent as $r)<a href="{{ route('student.scope.show', $r) }}" class="inline-flex max-w-full items-center gap-1.5 rounded-full bg-surface-container-lowest px-4 py-2 font-label-md text-label-md text-on-surface ring-1 ring-outline-variant/60 transition hover:-translate-y-0.5 hover:shadow-md"><span class="material-symbols-outlined text-[16px] text-secondary">history</span><span class="truncate">{{ $r->filename }}</span><span class="text-secondary">· {{ $r->created_at->timezone(config('academy.timezone'))->format('j M') }}</span></a>@endforeach
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
