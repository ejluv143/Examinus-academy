<x-app-layout>
    <x-slot name="title">Settings</x-slot>

    <div class="mx-auto w-full max-w-3xl px-space-lg py-space-xl">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Your account</div>
        <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Settings</h1>
        <p class="mt-space-xs font-body-md text-body-md text-secondary">How Examinus Academy looks and how your account is protected. Your name and email are in <a href="{{ route('profile') }}" class="font-semibold text-primary hover:underline">Profile</a>.</p>

        <section class="mt-space-xl border-t border-outline-variant/40 pt-space-lg">
            <h2 class="font-heading text-[18px] font-semibold text-on-surface">Appearance</h2>
            <p class="mt-1 font-body-sm text-body-sm text-secondary">Saved in this browser and applied on every page.</p>
            <div class="mt-space-md inline-block rounded-lg bg-surface-container-low p-0.5 text-on-surface-variant"><x-dimmer::controls /></div>
            <p class="mt-space-xs font-body-sm text-body-sm text-outline">Default · Light · Dark</p>
        </section>

        <section class="mt-space-xl border-t border-outline-variant/40 pt-space-lg">
            <h2 class="font-heading text-[18px] font-semibold text-on-surface">Password</h2>
            <p class="mt-1 font-body-sm text-body-sm text-secondary">Use a long, unique password.</p>
            <div class="mt-space-md max-w-xl"><livewire:profile.update-password-form /></div>
        </section>

        <section class="mt-space-xl border-t border-outline-variant/40 pt-space-lg">
            <h2 class="font-heading text-[18px] font-semibold text-on-surface">Sessions</h2>
            <div class="mt-space-md max-w-xl"><livewire:profile.sessions-form /></div>
        </section>

        <section class="mt-space-xl border-t border-outline-variant/40 pt-space-lg">
            <h2 class="font-heading text-[18px] font-semibold text-rose-700">Delete account</h2>
            <div class="mt-space-md max-w-xl"><livewire:profile.delete-user-form /></div>
        </section>
    </div>
</x-app-layout>
