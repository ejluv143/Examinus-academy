@php
    $about = [
        'functional' => ['icon' => 'checklist', 'text' => 'Test sessions, test cases by module with expected and actual output, PASS/FAIL, the summary table, the unit testing log and sign-off.'],
        'usability' => ['icon' => 'touch_app', 'text' => 'Participant details, role-based tasks with the observer\'s record, the usability feedback statements and the scoring (ISO/IEC 25010 interaction capability).'],
        'research' => ['icon' => 'fact_check', 'text' => 'E.1 ISO/IEC 25010 software quality questionnaire, E.2 operational effectiveness comparison, E.3 and E.4 transparency and accountability tools.'],
    ];
@endphp
<x-app-layout>
    <x-slot name="title">Test & Research Forms</x-slot>

    <div class="mx-auto w-full max-w-5xl px-space-lg py-space-xl">
        <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Test &amp; Research Forms</h1>
        <p class="mt-space-xs max-w-3xl font-body-md text-body-md text-secondary">The standard forms for testing and evaluating {{ $project->title ?: 'your system' }}. Fill each one in here and print it in the standard layout, or upload the finished file if your team already made it. Share a form with your adviser when it is ready.</p>

        @if (session('status'))<div role="status" class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        <div class="mt-space-lg grid grid-cols-1 gap-space-md lg:grid-cols-3">
            @foreach ($types as $type => $label)
                <section class="flex flex-col rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40" x-data="{ upload: false }">
                    <div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[26px] text-primary">{{ $about[$type]['icon'] }}</span><h2 class="font-heading text-[16px] font-semibold text-on-surface">{{ $label }}</h2></div>
                    <p class="mt-space-xs flex-1 font-body-sm text-body-sm text-secondary">{{ $about[$type]['text'] }}</p>

                    <form method="POST" action="{{ route('student.instruments.store') }}" class="mt-space-md" x-show="! upload">
                        @csrf<input type="hidden" name="type" value="{{ $type }}">
                        <button class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary hover:bg-primary"><span class="material-symbols-outlined text-[18px]">edit_note</span>Fill in here</button>
                    </form>
                    <button type="button" @click="upload = true" x-show="! upload" class="mt-space-xs text-left font-label-md text-label-md font-medium text-secondary hover:text-on-surface hover:underline">or upload a file you already made</button>

                    <form method="POST" action="{{ route('student.instruments.upload') }}" enctype="multipart/form-data" x-show="upload" x-cloak class="mt-space-md space-y-space-xs">
                        @csrf<input type="hidden" name="type" value="{{ $type }}">
                        <label class="block font-label-md text-label-md text-secondary" for="file-{{ $type }}">PDF or Word file, up to {{ $maxMb }} MB</label>
                        <input id="file-{{ $type }}" type="file" name="file" required accept=".pdf,.doc,.docx" class="w-full rounded-lg bg-surface-container-low p-space-xs font-body-sm text-body-sm text-on-surface file:mr-3 file:rounded-md file:border-0 file:bg-primary file:px-3 file:py-1 file:text-on-primary">
                        <div class="flex items-center gap-space-sm">
                            <button class="rounded-lg bg-primary px-space-md py-1.5 font-label-md text-label-md font-semibold text-on-primary">Upload</button>
                            <button type="button" @click="upload = false" class="font-label-md text-label-md text-secondary hover:underline">Cancel</button>
                        </div>
                    </form>
                </section>
            @endforeach
        </div>

        <h2 class="mt-space-xl font-heading text-[18px] font-semibold text-on-surface">Your team's forms</h2>
        @if ($instruments->isEmpty())
            <p class="mt-space-sm rounded-xl bg-surface-container-low px-space-lg py-space-xl text-center font-body-md text-body-md text-secondary">Nothing yet. Start one above, or upload a file you already made.</p>
        @else
            <ul class="mt-space-sm divide-y divide-outline-variant/40 rounded-xl bg-surface-container-lowest ring-1 ring-outline-variant/40">
                @foreach ($instruments as $i)
                    <li class="flex flex-col justify-between gap-space-sm p-space-md lg:flex-row lg:items-center" x-data>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $i->title }}</span>
                                <span class="rounded-full bg-surface-container px-2 py-0.5 font-label-sm text-label-sm text-secondary">{{ $i->typeLabel() }}</span>
                                <span class="rounded-full px-2 py-0.5 font-label-sm text-label-sm font-semibold {{ $i->isFinal() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $i->isFinal() ? ($i->review?->isApproved() ? 'Approved' : 'Shared with adviser') : 'Draft' }}</span>
                            </div>
                            <div class="mt-0.5 font-body-sm text-body-sm text-secondary">
                                {{ $i->isUpload() ? 'Uploaded file: '.$i->original_name.' ('.number_format($i->size / 1024).' KB)' : 'Filled in here' }}
                                · updated {{ $i->updated_at->diffForHumans() }}@if ($i->editor) by {{ $i->editor->name }}@endif
                            </div>
                            @include('student.instruments.review-banner', ['review' => $i->review, 'compact' => true])
                        </div>
                        <div class="flex flex-wrap items-center gap-x-space-md gap-y-space-xs font-label-md text-label-md font-semibold">
                            @if ($i->isFinal() || $i->review?->reviewed_at)<a href="{{ route('instruments.review', $i) }}" class="inline-flex items-center gap-1 text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">forum</span>Review</a>@endif
                            @if ($i->isUpload())
                                <a href="{{ route('instruments.file', $i) }}" class="inline-flex items-center gap-1 text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">download</span>Download</a>
                            @else
                                <a href="{{ route('student.instruments.edit', $i) }}" class="inline-flex items-center gap-1 text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">edit</span>Open</a>
                                <a href="{{ route('instruments.print', $i) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">print</span>Print</a>
                            @endif
                            @if ($i->isLocked())
                                <span class="inline-flex items-center gap-1 text-secondary"><span class="material-symbols-outlined text-[16px]">lock</span>Locked</span>
                            @else
                                <form method="POST" action="{{ route('student.instruments.share', $i) }}">@csrf<button class="text-secondary hover:text-on-surface hover:underline">{{ $i->isFinal() ? 'Take back' : ($i->review?->isReturned() ? 'Share again' : 'Share with adviser') }}</button></form>
                                <form method="POST" action="{{ route('student.instruments.destroy', $i) }}" x-ref="del{{ $i->id }}">@csrf @method('DELETE')
                                    <button type="button" class="text-rose-600 hover:underline" @click="$dispatch('confirm-action', { title: 'Delete this form?', text: 'This cannot be undone.', confirm: 'Delete', tone: 'danger', icon: 'delete', run: () => $refs.del{{ $i->id }}.submit() })">Delete</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-app-layout>
