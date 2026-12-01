<x-guest-layout>
    <div class="text-center">
        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-primary-container text-on-primary"><span class="material-symbols-outlined text-[30px]">mark_email_read</span></span>
        <h1 class="mt-space-md font-heading text-[24px] font-semibold tracking-tight">Email verified</h1>
        <p class="mt-space-sm font-body-md text-body-md text-on-surface-variant">Thanks, your email address is confirmed. Sign in to start using Examinus Academy.</p>

        <form method="POST" action="{{ route('logout') }}" class="mt-space-lg">
            @csrf
            <x-primary-button class="w-full justify-center">Continue to sign in</x-primary-button>
        </form>
    </div>
</x-guest-layout>
