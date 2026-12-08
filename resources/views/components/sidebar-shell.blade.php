@props(['items', 'section', 'label' => 'Main navigation'])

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
