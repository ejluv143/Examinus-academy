@php
    $faculty = auth()->user()->hasRole(\App\Enums\UserRole::Faculty);

    // Each section: a short heading and guidance on the left, the controls on the right.
    $sections = array_values(array_filter([
        ['key' => 'appearance', 'title' => 'Appearance', 'text' => 'Pick how Examinus Academy looks. It is saved in this browser and applied on every page.'],
        $faculty ? ['key' => 'ai', 'title' => 'AI assistant', 'text' => 'Connect your own AI account to draft revision comments from a manuscript. You always read and post them yourself.'] : null,
        ($faculty && config('academy.mcp_enabled')) ? ['key' => 'connector', 'title' => 'Claude connector', 'text' => 'Let Claude, Gemini CLI or Codex read your teams\' manuscripts and post comments you ask for.'] : null,
        ['key' => 'password', 'title' => 'Password', 'text' => 'Use a long, unique password that you do not use anywhere else.'],
        ['key' => 'sessions', 'title' => 'Sessions', 'text' => 'Where you are signed in. Log out the other devices if you lost one.'],
        ['key' => 'delete', 'title' => 'Delete account', 'text' => 'Removes your account for good.', 'danger' => true],
    ]));
@endphp

<x-app-layout>
    <x-slot name="title">Settings</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary via-primary to-primary-container p-space-lg text-on-primary shadow-sm">
            <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 h-60 w-60 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative">
                <div class="flex flex-wrap items-center gap-x-space-sm font-label-sm text-label-sm uppercase tracking-[0.16em] text-on-primary/80"><span>Your account</span><span class="h-px w-6 bg-on-primary/40"></span><span>{{ auth()->user()->role->label() }}</span></div>
                <h1 class="mt-space-sm font-heading text-[32px] font-semibold leading-[1.15] tracking-tight">Settings</h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-on-primary/90">How the app looks and how your account is protected. Your name and email are in <a href="{{ route('profile') }}" class="font-semibold underline underline-offset-2 hover:opacity-90">Profile</a>.</p>
            </div>
        </header>

        <div class="mt-space-lg space-y-space-md">
            @foreach ($sections as $i => $sec)
                <section id="{{ $sec['key'] }}" class="grid scroll-mt-24 grid-cols-1 gap-x-space-xl gap-y-space-md rounded-2xl bg-surface-container-lowest p-space-lg ring-1 {{ ($sec['danger'] ?? false) ? 'ring-rose-200' : 'ring-outline-variant/40' }} md:grid-cols-12">
                    <div class="md:col-span-4">
                        <div class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-primary-fixed font-data-tabular text-data-tabular font-bold text-primary">{{ $i + 1 }}</div>
                        <h2 class="font-heading text-[18px] font-semibold {{ ($sec['danger'] ?? false) ? 'text-rose-700' : 'text-on-surface' }}">{{ $sec['title'] }}</h2>
                        <p class="mt-1 max-w-xs font-body-sm text-body-sm text-secondary">{{ $sec['text'] }}</p>
                    </div>

                    <div class="md:col-span-8">
                        @switch($sec['key'])
                            @case('appearance')
                                {{-- Three previews. They write the same setting the top bar switcher does. --}}
                                <div x-data="{ t: localStorage.getItem('dimmer-theme') || 'default',
                                        set(v) { this.t = v; localStorage.setItem('dimmer-theme', v); document.documentElement.dataset.theme = v; document.documentElement.classList.toggle('dark', v === 'dark'); $dispatch('dimmer-theme-changed', v); } }"
                                    @dimmer-theme-changed.window="t = $event.detail" class="grid max-w-xl grid-cols-3 gap-space-md" role="radiogroup" aria-label="Theme">
                                    @foreach ([
                                        'default' => ['Default', 'Navy sidebar, light pages', '#213145', '#f8fafc', '#ffffff', '#cbd5e1'],
                                        'light' => ['Light', 'Everything light', '#ffffff', '#f4f6fa', '#ffffff', '#cbd5e1'],
                                        'dark' => ['Dark', 'Easy on the eyes at night', '#0b1220', '#0f172a', '#1e293b', '#475569'],
                                    ] as $value => [$label, $hint, $side, $page, $card, $line])
                                        <button type="button" role="radio" :aria-checked="t === '{{ $value }}'" aria-label="{{ $label }} theme" title="{{ $label }} theme" @click="set('{{ $value }}')"
                                            class="group rounded-xl p-space-xs text-left transition-all" :class="t === '{{ $value }}' ? 'ring-2 ring-primary' : 'ring-1 ring-outline-variant/60 hover:ring-outline'">
                                            <span class="flex h-24 overflow-hidden rounded-lg ring-1 ring-black/10" style="background: {{ $page }}" aria-hidden="true">
                                                <span class="w-1/4" style="background: {{ $side }}; {{ $value === 'light' ? 'border-right: 1px solid #e2e8f0' : '' }}"></span>
                                                <span class="flex flex-1 flex-col gap-1.5 p-2">
                                                    <span class="h-2 w-1/2 rounded" style="background: {{ $line }}"></span>
                                                    <span class="flex-1 rounded" style="background: {{ $card }}; box-shadow: 0 0 0 1px {{ $line }}55"></span>
                                                </span>
                                            </span>
                                            <span class="mt-space-xs flex items-center justify-between px-1 pb-1"><span><span class="block font-label-md text-label-md font-semibold text-on-surface">{{ $label }}</span><span class="block font-body-sm text-[12px] text-secondary">{{ $hint }}</span></span>
                                                <span class="material-symbols-outlined text-[18px] text-primary" x-show="t === '{{ $value }}'" x-cloak>check_circle</span></span>
                                        </button>
                                    @endforeach
                                </div>
                                @break
                            @case('ai')<div class="max-w-xl">@if (session('impersonator_id'))<x-impersonation-locked /> @else <livewire:profile.ai-assistant-form /> @endif</div>@break
                            @case('connector')<div class="max-w-xl">@if (session('impersonator_id'))<x-impersonation-locked /> @else <livewire:profile.mcp-access-form /> @endif</div>@break
                            @case('password')<div class="max-w-xl">@if (session('impersonator_id'))<x-impersonation-locked /> @else <livewire:profile.update-password-form /> @endif</div>@break
                            @case('sessions')<div class="max-w-xl">@if (session('impersonator_id'))<x-impersonation-locked /> @else <livewire:profile.sessions-form /> @endif</div>@break
                            @case('delete')<div class="max-w-xl">@if (session('impersonator_id'))<x-impersonation-locked /> @else <livewire:profile.delete-user-form /> @endif</div>@break
                        @endswitch
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-app-layout>
