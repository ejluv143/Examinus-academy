@php $user = auth()->user(); @endphp
<x-app-layout>
    <x-slot name="title">Profile</x-slot>

    <div class="mx-auto w-full max-w-3xl px-space-lg py-space-xl">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Your account</div>
        <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Profile</h1>
        <p class="mt-space-xs font-body-md text-body-md text-secondary">How you appear to your team, advisers and the coordinator. Theme, password and security are in <a href="{{ route('settings') }}" class="font-semibold text-primary hover:underline">Settings</a>.</p>

        <div class="mt-space-xl flex items-center gap-space-md">
            <span class="flex h-16 w-16 items-center justify-center rounded-full bg-primary-container font-heading text-[24px] font-semibold text-on-primary">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <div>
                <div class="font-heading text-[18px] font-semibold text-on-surface">{{ $user->name }}</div>
                <div class="mt-0.5 flex flex-wrap items-center gap-x-space-sm font-body-sm text-body-sm text-secondary">
                    <span class="rounded-full bg-surface-container px-2 py-0.5 font-label-sm text-label-sm font-semibold text-on-surface">{{ $user->role->label() }}</span>
                    @if ($user->student_no)<span>{{ $user->student_no }}</span>@endif
                    <span>{{ $user->email }}</span>
                </div>
            </div>
        </div>

        <section class="mt-space-xl border-t border-outline-variant/40 pt-space-lg">
            <h2 class="font-heading text-[18px] font-semibold text-on-surface">Details</h2>
            <p class="mt-1 font-body-sm text-body-sm text-secondary">Your name and email. Changing the email means verifying it again.</p>
            <div class="mt-space-md max-w-xl"><livewire:profile.update-profile-information-form /></div>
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
