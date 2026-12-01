@props(['title', 'updated'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.theme-init')

        <title>{{ $title }} · {{ config('app.name', 'Examinus Academy') }}</title>

        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-surface font-body text-body-md text-on-surface antialiased">
        <main class="mx-auto max-w-2xl px-space-lg py-space-xl">
            <a href="{{ url('/') }}" class="mb-space-xl flex items-center gap-space-sm" aria-label="Examinus Academy">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary-container text-on-primary"><span class="material-symbols-outlined text-[20px]">school</span></span>
                <span class="font-heading text-[18px] font-semibold text-on-surface">Examinus Academy</span>
            </a>

            <h1 class="font-heading text-[28px] font-semibold tracking-tight">{{ $title }}</h1>
            <p class="mt-1 font-label-sm text-label-sm text-on-surface-variant">Last updated {{ $updated }}</p>

            <div class="mt-space-lg space-y-space-md leading-relaxed">
                {{ $slot }}
            </div>

            <nav class="mt-space-xl flex gap-space-md border-t border-outline-variant pt-space-md font-label-sm text-label-sm text-on-surface-variant" aria-label="Legal">
                <a href="{{ route('legal.terms') }}" class="hover:text-primary hover:underline">Terms of Service</a>
                <a href="{{ route('legal.privacy') }}" class="hover:text-primary hover:underline">Privacy Policy</a>
                <a href="{{ url('/login') }}" class="ml-auto hover:text-primary hover:underline">Back to sign in</a>
            </nav>
        </main>
    </body>
</html>
