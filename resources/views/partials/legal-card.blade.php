{{-- Floating legal card on the sign-in and registration pages. --}}
<aside class="pointer-events-none fixed inset-x-0 bottom-4 z-40 flex justify-center px-space-md" aria-label="Legal">
    <p class="pointer-events-auto rounded-xl border border-outline-variant bg-surface-container-lowest px-space-md py-space-sm text-center font-label-sm text-label-sm text-on-surface-variant shadow-lg">
        By continuing you agree to our
        <a href="{{ route('legal.terms') }}" class="font-medium text-primary hover:underline">Terms of Service</a>
        and
        <a href="{{ route('legal.privacy') }}" class="font-medium text-primary hover:underline">Privacy Policy</a>.
    </p>
</aside>
