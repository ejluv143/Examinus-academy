<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="academy-auth" content="1">
        @include('partials.theme-init')

        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>

        {{-- Icons: Material Symbols from Google Fonts (needs internet; self-host later if the school network blocks it). --}}
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="bg-surface font-body text-body-md text-on-surface antialiased" x-data="{
        nav: false,
        collapsed: localStorage.getItem('sidebarCollapsed') === '1',
        fullscreen: false,
        // Phones open the menu as a drawer; larger screens hide it to give the page the whole width.
        toggleMenu() { window.matchMedia('(min-width: 1024px)').matches ? this.collapsed = ! this.collapsed : this.nav = ! this.nav; },
        toggleFullscreen() { document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen().catch(() => {}); },
    }" x-init="$watch('collapsed', v => localStorage.setItem('sidebarCollapsed', v ? '1' : '0'))" @fullscreenchange.window="fullscreen = !! document.fullscreenElement">
        @include('partials.loader')
        <x-confirm-dialog />

        @if (auth()->user()->isStudent())
            <x-student-sidebar />
        @else
            <x-sidebar />
        @endif

        {{-- Mobile backdrop --}}
        <div x-show="nav" x-cloak x-transition.opacity @click="nav = false" class="fixed inset-0 z-40 bg-inverse-surface/50 lg:hidden"></div>

        <div class="transition-[padding] duration-200" :class="(collapsed || fullscreen) ? 'lg:pl-0' : 'lg:pl-64'">
            <x-topbar />

            <main id="app-main" class="relative min-h-screen bg-surface" :class="fullscreen ? 'pt-0' : 'pt-16'">
                @include('partials.skeleton')
                @if (isset($header))
                    <div class="mx-auto w-full max-w-7xl px-space-lg pt-space-lg">
                        {{ $header }}
                    </div>
                @endif
                @if (! auth()->user()->isStudent() && ($viewTerm = \App\Models\Term::viewing()) && ! $viewTerm->is_current)
                    <div class="mx-auto flex w-full max-w-7xl flex-wrap items-center justify-between gap-space-sm px-space-lg pt-space-md">
                        <div class="flex w-full flex-wrap items-center justify-between gap-space-sm rounded-xl bg-tertiary-fixed px-space-md py-space-sm text-on-tertiary-fixed">
                            <span class="flex items-start gap-space-xs font-body-md text-body-md"><span class="material-symbols-outlined mt-0.5 text-[20px]">history</span><span>You are looking at <strong>{{ $viewTerm->fullLabel() }}</strong>. Teams, defenses and scores from other terms are not shown here, so a term with no work yet looks empty.</span></span>
                            @if ($currentTerm = \App\Models\Term::current())
                                <form method="POST" action="{{ route('term.select') }}">@csrf<input type="hidden" name="term" value="{{ $currentTerm->id }}"><button class="rounded-full bg-primary px-space-md py-1 font-label-md text-label-md font-semibold text-on-primary">Back to {{ $currentTerm->fullLabel() }}</button></form>
                            @endif
                        </div>
                    </div>
                @endif
                @if (request()->routeIs('dashboard', 'student.dashboard'))<x-announcements />@endif
                {{ $slot }}
            </main>
        </div>
        <x-impersonation-banner />
        @livewireScripts
        @if (auth()->check() && app(\App\Services\ChatService::class)->canChat(auth()->user()))
            <x-chat-window />
        @endif
    </body>
</html>
