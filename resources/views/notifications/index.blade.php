<x-app-layout>
    <x-slot name="title">Notifications</x-slot>

    <div class="mx-auto w-full max-w-3xl px-space-lg py-space-xl">
        <div class="flex flex-col justify-between gap-space-sm sm:flex-row sm:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Notifications</h1>
                <p class="mt-space-xs font-body-md text-body-md text-secondary">{{ $unread ? $unread.' unread' : 'Nothing unread' }}. Things that happen to your teams, files, consultations and defenses show up here.</p>
            </div>
            <div class="flex flex-wrap items-center gap-space-xs">
                <a href="{{ route('notifications.index', $only ? [] : ['show' => 'unread']) }}" class="rounded-full px-space-md py-1.5 font-label-md text-label-md font-semibold text-on-surface ring-1 ring-outline-variant hover:bg-surface-container">{{ $only ? 'Show all' : 'Only unread' }}</a>
                @if ($unread)
                    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="rounded-full bg-inverse-surface px-space-md py-1.5 font-label-md text-label-md text-inverse-on-surface hover:bg-on-surface">Mark all as read</button></form>
                @endif
            </div>
        </div>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif

        <ul class="mt-space-lg divide-y divide-outline-variant/40 border-y border-outline-variant/40">
            @forelse ($items as $n)
                <li>
                    <a href="{{ $n['href'] }}" class="flex gap-space-md py-space-md transition-colors hover:bg-surface-container-low {{ $n['read'] ? '' : 'bg-primary-fixed/10' }}">
                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $n['read'] ? 'bg-surface-container text-secondary' : 'bg-primary-fixed text-primary' }}"><span class="material-symbols-outlined text-[20px]">{{ $n['icon'] }}</span></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-body-md text-body-md text-on-surface {{ $n['read'] ? '' : 'font-semibold' }}">{{ $n['title'] }}</span>
                            <span class="block font-body-md text-body-md text-secondary">{{ $n['body'] }}</span>
                            <span class="mt-0.5 block font-label-sm text-label-sm text-outline">{{ $n['when'] }}</span>
                        </span>
                        @unless ($n['read'])<span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-primary" aria-label="Unread"></span>@endunless
                    </a>
                </li>
            @empty
                <li class="py-space-xl text-center font-body-md text-body-md text-secondary"><span class="material-symbols-outlined text-[32px] text-outline">notifications_off</span><span class="mt-1 block">{{ $only ? 'No unread notifications.' : 'No notifications yet.' }}</span></li>
            @endforelse
        </ul>

        <div class="mt-space-lg">{{ $items->links() }}</div>
    </div>
</x-app-layout>
