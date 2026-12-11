@php $user = auth()->user(); @endphp
<x-app-layout>
    <x-slot name="title">Profile</x-slot>

    <div class="mx-auto w-full max-w-3xl px-space-lg py-space-xl">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Your account</div>
        <h1 class="mt-1 font-heading text-[26px] font-semibold leading-[1.15] tracking-tight text-on-surface">Profile</h1>
        <p class="mt-1 font-body-md text-body-md text-secondary">How you appear to your team, advisers and the coordinator. Theme, password and security are in <a href="{{ route('settings') }}" class="font-semibold text-primary hover:underline">Settings</a>.</p>

        <div class="hero relative mt-space-lg flex flex-col gap-space-md overflow-hidden rounded-2xl p-space-md text-on-surface shadow-sm ring-1 ring-outline-variant/40 sm:flex-row sm:items-center sm:gap-space-lg" x-data="{ preview: null, name: '', pick(e) { const f = e.target.files[0]; this.preview = f ? URL.createObjectURL(f) : null; this.name = f ? f.name : ''; } }">
            <div class="pointer-events-none absolute -right-20 -top-20 h-56 w-56 rounded-full opacity-25 blur-3xl bg-primary-container"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-56 w-56 rounded-full opacity-15 blur-3xl bg-tertiary-container"></div>
            <div class="relative shrink-0 rounded-full p-1" style="background: linear-gradient(135deg,#6366f1,#ec4899)">
                <div class="rounded-full bg-surface-container-lowest p-1">
                    <template x-if="preview"><img :src="preview" alt="Preview of your new photo" class="h-24 w-24 rounded-full object-cover"></template>
                    <div x-show="! preview"><x-avatar :user="$user" size="h-24 w-24" text="text-[34px]" /></div>
                </div>
            </div>

            <div class="relative min-w-0 flex-1">
                <div class="font-heading text-[22px] font-semibold leading-tight text-on-surface">{{ $user->name }}</div>
                <div class="mt-0.5 flex flex-wrap items-center gap-x-space-sm font-body-sm text-body-sm text-secondary">
                    <span class="rounded-full bg-surface-container-lowest px-2.5 py-0.5 font-label-sm text-label-sm font-semibold text-primary ring-1 ring-outline-variant/50">{{ $user->role->label() }}</span>
                    @if ($user->student_no)<span>{{ $user->student_no }}</span>@endif
                    <span>{{ $user->email }}</span>
                </div>

                @if (session('status'))<p class="mt-space-sm rounded-lg bg-secondary-container px-space-sm py-1 font-body-sm text-body-sm text-on-secondary-container">{{ session('status') }}</p>@endif
                @error('photo')<p role="alert" class="mt-space-sm rounded-lg bg-error-container px-space-sm py-1 font-body-sm text-body-sm text-on-error-container">{{ $message }}</p>@enderror

                <form method="POST" action="{{ route('profile.photo.store') }}" enctype="multipart/form-data" class="mt-space-sm flex flex-wrap items-center gap-space-xs">
                    @csrf
                    <label class="cursor-pointer rounded-full bg-on-surface px-space-md py-1.5 font-label-md text-label-md font-semibold text-surface shadow-sm transition hover:opacity-90">
                        <input type="file" name="photo" accept="{{ collect(\App\Services\AvatarService::types())->map(fn ($t) => '.'.$t)->implode(',') }}" class="sr-only" @change="pick($event)">
                        <span x-text="preview ? 'Choose another' : '{{ $user->avatar_path ? 'Change photo' : 'Upload photo' }}'">{{ $user->avatar_path ? 'Change photo' : 'Upload photo' }}</span>
                    </label>
                    <button x-show="preview" x-cloak class="rounded-full bg-primary px-space-md py-1.5 font-label-md text-label-md font-semibold text-on-primary hover:opacity-90">Save photo</button>
                    <span x-show="name" x-cloak x-text="name" class="max-w-[14rem] truncate font-body-sm text-body-sm text-secondary"></span>
                </form>

                @if ($user->avatar_path)
                    <form method="POST" action="{{ route('profile.photo.destroy') }}" x-data class="mt-space-xs" x-ref="removeForm">
                        @csrf @method('DELETE')
                        <button type="button" @click="$dispatch('confirm-action', { title: 'Remove your photo?', text: 'Your initial is shown instead. You can upload a new photo at any time.', confirm: 'Remove', icon: 'no_photography', run: () => $refs.removeForm.submit() })" class="font-label-md text-label-md font-semibold text-rose-700 hover:underline">Remove photo</button>
                    </form>
                @endif
                <p class="mt-space-xs font-body-sm text-body-sm text-outline">{{ strtoupper(implode(', ', array_unique(array_map(fn ($t) => $t === 'jpeg' ? 'jpg' : $t, \App\Services\AvatarService::types())))) }}, up to {{ \App\Services\AvatarService::MAX_KB / 1024 }} MB. It is cropped to a square. Your team, adviser and coordinator can see it.</p>
            </div>
        </div>

        <section class="mt-space-md rounded-3xl bg-surface-container-lowest p-space-md shadow-sm ring-1 ring-outline-variant/40">
            <h2 class="flex items-center gap-2 font-heading text-[18px] font-semibold text-on-surface"><span class="flex h-8 w-8 items-center justify-center rounded-xl bg-primary-fixed text-primary"><span class="material-symbols-outlined text-[18px]">badge</span></span>Details</h2>
            <p class="mt-1 font-body-sm text-body-sm text-secondary">Your name and email. Changing the email means verifying it again.</p>
            <div class="mt-space-md max-w-xl">@if (session('impersonator_id'))<x-impersonation-locked /> @else <livewire:profile.update-profile-information-form /> @endif</div>
        </section>

        @if ($context)
            <section class="mt-space-md rounded-3xl bg-surface-container-lowest p-space-md shadow-sm ring-1 ring-outline-variant/40">
                <h2 class="flex items-center gap-2 font-heading text-[18px] font-semibold text-on-surface"><span class="flex h-8 w-8 items-center justify-center rounded-xl bg-primary-fixed text-primary"><span class="material-symbols-outlined text-[18px]">event</span></span>This term</h2>
                <p class="mt-1 font-body-sm text-body-sm text-secondary">{{ $termLabel }}. Managed through your team and the coordinator, so these can't be edited here.</p>
                <dl class="mt-space-md grid grid-cols-1 gap-space-xs sm:grid-cols-2">
                    @foreach ($context as [$label, $value])
                        <div class="flex items-baseline justify-between gap-space-md rounded-2xl bg-surface-container-low px-space-sm py-space-xs"><dt class="font-label-md text-label-md text-outline">{{ $label }}</dt><dd class="text-right font-body-md text-body-md text-on-surface">{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif
    </div>
</x-app-layout>
