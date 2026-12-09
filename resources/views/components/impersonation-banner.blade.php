@if (session('impersonator_id') && auth()->check())
    {{-- Shown on every page while a super admin is viewing the app as someone else. --}}
    <div role="status" class="fixed inset-x-0 bottom-0 z-[100] flex flex-col items-center justify-center gap-space-xs bg-amber-400 px-space-md py-space-sm text-amber-950 shadow-[0_-2px_8px_rgba(0,0,0,.25)] sm:flex-row sm:gap-space-md">
        <p class="font-label-md text-label-md"><span class="material-symbols-outlined align-middle text-[18px]">visibility</span> You are viewing as <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->role->label() }}). Everything you do is recorded as them, with your name beside it. Password, email, photo and keys are locked.</p>
        <form method="POST" action="{{ route('impersonation.stop') }}">@csrf
            <button class="rounded-full bg-amber-950 px-space-md py-1 font-label-md text-label-md font-semibold text-amber-50 hover:bg-black">Stop viewing</button>
        </form>
    </div>
@endif
