<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @include('partials.theme-init')

        <title>{{ config('app.name', 'Examinus Academy') }}</title>

        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-surface font-body text-body-md text-on-surface antialiased">
        @include('partials.loader')
        <x-confirm-dialog />
        <div class="grid min-h-screen lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">

            @if (request()->routeIs('register'))
                <x-register-aside />
            @elseif (request()->routeIs('login'))
                <x-login-aside />
            @else
            {{-- Brand panel: always navy, whatever the theme --}}
            <aside class="relative hidden overflow-hidden bg-[#213145] p-space-xl text-white lg:flex lg:flex-col lg:justify-between" aria-hidden="true">
                <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-primary/20 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-indigo-400/10 blur-3xl"></div>

                <div class="relative flex items-center gap-space-sm">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-container text-on-primary"><span class="material-symbols-outlined text-[24px]">school</span></span>
                    <div class="leading-tight"><div class="font-heading text-[18px] font-semibold">Examinus</div><div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-white/60">Academy</div></div>
                </div>

                <div class="relative">
                    <h2 class="max-w-md font-heading text-[40px] font-semibold leading-[1.1] tracking-tight">Capstone, from first idea to <span class="text-sky-300">signed approval</span>.</h2>
                    <p class="mt-space-md max-w-md font-body-md text-body-md text-white/70">One place for your team, proposal, files, journal, defense and grades.</p>

                    {{-- The road every team walks --}}
                    <ol class="mt-space-xl grid max-w-md grid-cols-5 text-center">
                        @foreach (['Team', 'Proposal', 'Adviser', 'Defense', 'Approval'] as $i => $step)
                            <li class="relative">
                                @if ($i < 4)<span class="absolute left-1/2 top-[11px] h-px w-full {{ $i < 2 ? 'bg-sky-300/70' : 'bg-white/20' }}"></span>@endif
                                <span class="relative z-10 mx-auto flex h-[22px] w-[22px] items-center justify-center rounded-full text-[11px] font-semibold {{ $i < 2 ? 'bg-sky-300 text-[#213145]' : ($i === 2 ? 'border-2 border-sky-300 bg-[#213145] text-sky-200' : 'border border-white/30 bg-[#213145] text-white/50') }}">{{ $i + 1 }}</span>
                                <span class="mt-1.5 block font-label-sm text-[11px] {{ $i <= 2 ? 'text-white/90' : 'text-white/45' }}">{{ $step }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <div class="relative font-label-sm text-label-sm text-white/50">San Isidro College · School of Information Technology</div>
            </aside>
            @endif

            {{-- Form --}}
            <main class="flex min-h-screen flex-col items-center justify-center px-space-lg py-space-xl">
                <div @class(['auth-enter w-full', 'max-w-sm' => ! request()->routeIs('register', 'login'), 'max-w-md' => request()->routeIs('register', 'login')])>
                    <a href="/" class="mb-space-xl flex items-center gap-space-sm lg:hidden" aria-label="Examinus Academy">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary-container text-on-primary"><span class="material-symbols-outlined text-[20px]">school</span></span>
                        <span class="font-heading text-[18px] font-semibold text-on-surface">Examinus Academy</span>
                    </a>

                    {{ $slot }}
                </div>
            </main>
        </div>

        @if (request()->routeIs('login', 'register'))
            @include('partials.legal-card')
        @endif
    </body>
</html>
