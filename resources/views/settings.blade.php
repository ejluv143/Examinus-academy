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

    <div class="mx-auto w-full max-w-7xl px-space-md py-space-xl sm:px-space-lg">
        <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Settings</h1>
        <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">How the app looks and how your account is protected.</p>

        <a href="{{ route('profile') }}" class="mt-space-lg flex items-center gap-space-md rounded-2xl bg-board p-space-md text-on-board hover:opacity-95 sm:p-space-lg">
            @if (auth()->user()->avatar_path)<x-avatar :user="auth()->user()" size="h-14 w-14" />@else<span aria-hidden="true" class="flex h-14 w-14 shrink-0 items-center justify-center rounded-t-2xl rounded-b-md bg-board-seat font-heading text-[18px] font-semibold text-white">{{ auth()->user()->initials() }}</span>@endif
            <span class="min-w-0 flex-1"><span class="block truncate font-heading text-[20px] font-semibold text-white">{{ auth()->user()->name }}</span><span class="block truncate font-body-md text-body-md">{{ auth()->user()->email }}, {{ auth()->user()->role->label() }}</span></span>
            <span class="shrink-0 font-label-md text-label-md font-medium text-white">Edit profile</span>
        </a>

        <div class="mt-space-md divide-y divide-outline-variant/60">
            @foreach ($sections as $sec)
                <section id="{{ $sec['key'] }}" class="grid scroll-mt-24 grid-cols-1 gap-x-space-xl gap-y-space-md py-space-xl md:grid-cols-12">
                    <div class="md:col-span-4">
                        <h2 class="font-heading text-[18px] font-semibold {{ ($sec['danger'] ?? false) ? 'text-error' : 'text-on-surface' }}">{{ $sec['title'] }}</h2>
                        <p class="mt-1 max-w-xs font-body-md text-body-md text-secondary">{{ $sec['text'] }}</p>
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
                                            class="group flex flex-col rounded-xl p-space-xs text-left transition-all" :class="t === '{{ $value }}' ? 'ring-2 ring-primary' : 'ring-1 ring-outline-variant/60 hover:ring-outline'">
                                            <span class="flex h-24 w-full overflow-hidden rounded-lg ring-1 ring-black/10" style="background: {{ $page }}" aria-hidden="true">
                                                <span class="w-1/4" style="background: {{ $side }}; {{ $value === 'light' ? 'border-right: 1px solid #e2e8f0' : '' }}"></span>
                                                <span class="flex flex-1 flex-col gap-1.5 p-2">
                                                    <span class="h-2 w-1/2 rounded" style="background: {{ $line }}"></span>
                                                    <span class="flex-1 rounded" style="background: {{ $card }}; box-shadow: 0 0 0 1px {{ $line }}55"></span>
                                                </span>
                                            </span>
                                            <span class="mt-space-xs flex w-full items-start justify-between px-1 pb-1"><span><span class="block font-label-md text-label-md font-semibold text-on-surface">{{ $label }}</span><span class="block font-body-sm text-[12px] text-secondary">{{ $hint }}</span></span>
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
