@props(['items', 'section', 'label' => 'Main navigation', 'assistant' => []])

{{-- The shared sidebar frame: brand, grouped menu, and the signed-in person's card. Styles are the .sb-* rules in app.css. --}}
<aside
    class="sb fixed left-0 top-0 z-50 flex h-full w-64 flex-col transition-transform"
    :class="nav && ! fullscreen ? 'translate-x-0' : ((collapsed || fullscreen) ? '-translate-x-full' : '-translate-x-full lg:translate-x-0')"
    aria-label="{{ $label }}"
>
    <a href="/" class="sb-brand" aria-label="Examinus Academy">
        <span class="sb-mark"><span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' 1">school</span></span>
        <span class="flex flex-col leading-none">
            <span class="sb-name">Examinus</span>
            <span class="sb-sub">Academy</span>
        </span>
    </a>

    <x-mode-switcher />

    <div class="sb-scroll">
        <p class="sb-section"><span>{{ $section }}</span></p>

        <nav class="sb-nav">
            @foreach ($items as $item)
                @continue (isset($item['permission']) && ! (($perm = \App\Enums\Permission::tryFrom($item['permission'])) && auth()->user()->hasPermission($perm)))
                @php
                    $href = $item['route'] ? route($item['route']) : '#';
                    $active = $item['route'] && request()->routeIs($item['match'] ?? $item['route']);
                @endphp
                <a href="{{ $href }}" @if ($active) aria-current="page" @endif @class(['sb-link', 'is-active' => $active, 'opacity-70' => ! $item['route']])>
                    <span class="sb-icon"><span class="material-symbols-outlined text-[20px]" @if ($active) style="font-variation-settings: 'FILL' 1" @endif>{{ $item['icon'] }}</span></span>
                    <span class="flex-1 truncate">{{ $item['label'] }}</span>
                    @isset($item['badge'])
                        <span class="sb-badge">{{ $item['badge'] }}</span>
                    @endisset
                </a>
            @endforeach
        </nav>

        @if ($assistant)
            {{-- Research assistant: a group opens to its tools; single tools carry a one-line help --}}
            <p class="sb-section"><span>Research assistant</span></p>
            <nav class="sb-nav" aria-label="Research assistant">
                @foreach ($assistant as $entry)
                    @if (isset($entry['children']) && collect($entry['children'])->every(fn ($c) => $c['soon'] ?? false))
                        <div class="sb-link w-full cursor-not-allowed opacity-50" aria-disabled="true" title="Coming soon"><span class="flex-1 truncate pl-2">{{ $entry['label'] }}</span><span class="rounded-full bg-white/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider">Soon</span></div>
                    @elseif (isset($entry['children']))
                        @php $groupOn = collect($entry['children'])->contains(fn ($c) => request()->is('student/assistant/'.$c['params']['tool'].'*')); @endphp
                        <div x-data="{ open: {{ $groupOn ? 'true' : 'false' }} }">
                            <button type="button" @click="open = ! open" :aria-expanded="open" @class(['sb-link w-full text-left', 'is-active' => $groupOn])>
                                <span class="flex-1 truncate pl-2">{{ $entry['label'] }}</span>
                                <span class="material-symbols-outlined text-[18px] transition" :class="open && 'rotate-180'">expand_more</span>
                            </button>
                            <div x-show="open" x-cloak class="sb-sub-list">
                                @foreach ($entry['children'] as $child)
                                    @php $on = request()->is('student/assistant/'.$child['params']['tool'].'*'); @endphp
                                    @if ($child['soon'] ?? false)<span class="sb-sub-link cursor-not-allowed opacity-50" aria-disabled="true" title="Coming soon">{{ $child['label'] }} <em class="ml-1 text-[10px] not-italic uppercase">Soon</em></span>@else
                                    <a href="{{ route($child['route'], $child['params']) }}" @if ($on) aria-current="page" @endif @class(['sb-sub-link', 'is-active' => $on])>{{ $child['label'] }}</a>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @elseif ($entry['soon'] ?? false)
                        <div class="sb-link cursor-not-allowed opacity-50" aria-disabled="true" title="Coming soon"><span class="flex min-w-0 flex-1 flex-col pl-2 leading-tight"><span class="truncate">{{ $entry['label'] }}</span></span><span class="rounded-full bg-white/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider">Soon</span></div>
                    @else
                        @php $on = request()->is('student/assistant/'.$entry['params']['tool'].'*'); @endphp
                        <a href="{{ route($entry['route'], $entry['params']) }}" @if ($on) aria-current="page" @endif @class(['sb-link', 'is-active' => $on])>
                            <span class="flex min-w-0 flex-1 flex-col pl-2 leading-tight"><span class="truncate">{{ $entry['label'] }}</span>@if ($entry['help'] ?? null)<span class="text-[12px] font-normal opacity-70">{{ $entry['help'] }}</span>@endif</span>
                            <span class="material-symbols-outlined text-[18px] opacity-70">chevron_right</span>
                        </a>
                    @endif
                @endforeach
            </nav>
        @endif
    </div>

    {{-- The theme button sits just above the person's card; its menu opens upward. --}}
    <div class="relative mx-3 mt-3 flex items-center justify-between">
        <span class="sb-user-role pl-1 uppercase tracking-wider">Theme</span>
        <x-dimmer::controls variant="sidebar" />
    </div>
    <a href="{{ route('settings') }}" class="sb-user !mt-2" title="Profile and settings">
        <x-avatar :user="auth()->user()" size="h-9 w-9" />
        <span class="flex min-w-0 flex-1 flex-col leading-tight">
            <span class="sb-user-name truncate">{{ auth()->user()->name }}</span>
            <span class="sb-user-role truncate">{{ auth()->user()->role->label() }} · San Isidro College</span>
        </span>
        <span class="material-symbols-outlined text-[18px] opacity-60">chevron_right</span>
    </a>
</aside>
