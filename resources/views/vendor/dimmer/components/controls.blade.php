@props([
    'forceMode' => null,
    'variant' => 'topbar',   // topbar: a round button with the menu below; sidebar: a small button in the user card, menu above
])

{{--
    Published from awcodes/dimmer and changed: there are three separate themes, not light/dark/system.
      default  the app's own look: light pages with a navy sidebar (it does not follow the device)
      light    an all-light look, including the sidebar
      dark     the dark look
    The choice is kept in localStorage ('dimmer-theme') and shown as data-theme on <html>; only `dark` also adds the
    `dark` class that Tailwind's dark: variant and the editor read. partials/theme-init.blade.php applies it before paint.
--}}
<div
    x-data="{
        dimmerTheme: null,
        open: false,

        init: function () {
            let saved = localStorage.getItem('dimmer-theme');

            // 'system' was the old name of the default theme
            if (! saved || ! ['default', 'light', 'dark'].includes(saved)) {
                saved = '{{ $forceMode ?? "default" }}'
            }

            this.dimmerTheme = saved
            localStorage.setItem('dimmer-theme', saved)
            this.apply()

            $dispatch('dimmer-theme-changed', this.dimmerTheme)

            $watch('dimmerTheme', (theme) => {
                this.apply()
                localStorage.setItem('dimmer-theme', theme)
                $dispatch('dimmer-theme-changed', theme)
            })
        },
        apply() {
            document.documentElement.dataset.theme = this.dimmerTheme
            document.documentElement.classList.toggle('dark', this.dimmerTheme === 'dark')
        },
    }"
    class="dimmer-controls {{ $variant === 'sidebar' ? '' : 'relative' }}"
    role="group"
    aria-label="Theme"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
    @dimmer-theme-changed.window="if ($event.detail !== dimmerTheme) dimmerTheme = $event.detail"
>
    {{-- One palette button; the three themes are in the menu under it. --}}
    <button type="button" @click="open = ! open" :aria-expanded="open" aria-haspopup="true" aria-label="Theme" title="Theme"
        class="{{ $variant === 'sidebar' ? 'sb-theme-btn flex h-9 w-9 items-center justify-center rounded-full transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary' : 'flex h-10 w-10 items-center justify-center rounded-full bg-surface-container-high text-on-surface transition-colors hover:bg-surface-container-highest focus:outline-none focus-visible:ring-2 focus-visible:ring-primary' }}">
        <span class="material-symbols-outlined text-[22px]" style="font-variation-settings: 'FILL' 1">palette</span>
    </button>

    <div x-show="open" x-cloak x-transition class="theme-menu absolute z-50 overflow-hidden rounded-xl {{ $variant === 'sidebar' ? 'bottom-0 left-full z-[60] ml-5 w-64' : 'right-0 mt-2 w-60' }} bg-surface-container-lowest p-space-xs shadow-xl ring-1 ring-outline-variant/40" role="menu" aria-label="Choose a theme">
        @foreach ([['default', 'Default', 'Navy sidebar, light pages', 'palette'], ['light', 'Light', 'Everything light', 'light_mode'], ['dark', 'Dark', 'Easy on the eyes at night', 'dark_mode']] as [$value, $label, $hint, $icon])
            <button type="button" role="menuitemradio" :aria-checked="dimmerTheme === '{{ $value }}'" @click="dimmerTheme = '{{ $value }}'; open = false"
                class="flex w-full items-center gap-space-sm rounded-lg px-space-sm py-space-sm text-left transition-colors hover:bg-surface-container-low" :class="dimmerTheme === '{{ $value }}' ? 'bg-primary-fixed/40' : ''">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-surface-container-high text-on-surface"><span class="material-symbols-outlined text-[20px]">{{ $icon }}</span></span>
                <span class="min-w-0 flex-1"><span class="block font-label-md text-label-md font-semibold text-on-surface">{{ $label }}</span><span class="block font-body-sm text-[12px] text-secondary">{{ $hint }}</span></span>
                <span class="material-symbols-outlined text-[20px] text-primary" x-show="dimmerTheme === '{{ $value }}'" x-cloak>check_circle</span>
            </button>
        @endforeach
    </div>
</div>
