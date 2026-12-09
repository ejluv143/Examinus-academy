@php $user = auth()->user(); @endphp
<x-app-layout>
    <x-slot name="title">Profile</x-slot>

    <div class="mx-auto w-full max-w-3xl px-space-lg py-space-xl">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Your account</div>
        <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Profile</h1>
        <p class="mt-space-xs font-body-md text-body-md text-secondary">How you appear to your team, advisers and the coordinator. Theme, password and security are in <a href="{{ route('settings') }}" class="font-semibold text-primary hover:underline">Settings</a>.</p>

        <div class="mt-space-xl flex flex-col gap-space-md sm:flex-row sm:items-center sm:gap-space-lg" x-data="{ preview: null, name: '', pick(e) { const f = e.target.files[0]; this.preview = f ? URL.createObjectURL(f) : null; this.name = f ? f.name : ''; } }">
            <div class="relative">
                <template x-if="preview"><img :src="preview" alt="Preview of your new photo" class="h-24 w-24 rounded-full object-cover ring-4 ring-primary/30"></template>
                <div x-show="! preview"><x-avatar :user="$user" size="h-24 w-24" text="text-[34px]" /></div>
            </div>

            <div class="min-w-0 flex-1">
                <div class="font-heading text-[18px] font-semibold text-on-surface">{{ $user->name }}</div>
                <div class="mt-0.5 flex flex-wrap items-center gap-x-space-sm font-body-sm text-body-sm text-secondary">
                    <span class="rounded-full bg-surface-container px-2 py-0.5 font-label-sm text-label-sm font-semibold text-on-surface">{{ $user->role->label() }}</span>
                    @if ($user->student_no)<span>{{ $user->student_no }}</span>@endif
                    <span>{{ $user->email }}</span>
                </div>

                @if (session('status'))<p class="mt-space-sm rounded-lg bg-secondary-container px-space-sm py-1 font-body-sm text-body-sm text-on-secondary-container">{{ session('status') }}</p>@endif
                @error('photo')<p role="alert" class="mt-space-sm rounded-lg bg-error-container px-space-sm py-1 font-body-sm text-body-sm text-on-error-container">{{ $message }}</p>@enderror

                <form method="POST" action="{{ route('profile.photo.store') }}" enctype="multipart/form-data" class="mt-space-sm flex flex-wrap items-center gap-space-xs">
                    @csrf
                    <label class="cursor-pointer rounded-full px-space-md py-1.5 font-label-md text-label-md font-semibold text-primary ring-1 ring-primary hover:bg-primary-fixed/40">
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

        <section class="mt-space-xl border-t border-outline-variant/40 pt-space-lg">
            <h2 class="font-heading text-[18px] font-semibold text-on-surface">Details</h2>
            <p class="mt-1 font-body-sm text-body-sm text-secondary">Your name and email. Changing the email means verifying it again.</p>
            <div class="mt-space-md max-w-xl">@if (session('impersonator_id'))<x-impersonation-locked /> @else <livewire:profile.update-profile-information-form /> @endif</div>
        </section>

        @if ($context)
            <section class="mt-space-xl border-t border-outline-variant/40 pt-space-lg">
                <h2 class="font-heading text-[18px] font-semibold text-on-surface">This term</h2>
                <p class="mt-1 font-body-sm text-body-sm text-secondary">{{ $termLabel }}. Managed through your team and the coordinator, so these can't be edited here.</p>
                <dl class="mt-space-md divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                    @foreach ($context as [$label, $value])
                        <div class="flex items-baseline justify-between gap-space-md py-space-sm"><dt class="font-label-md text-label-md text-outline">{{ $label }}</dt><dd class="text-right font-body-md text-body-md text-on-surface">{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif
    </div>
</x-app-layout>
