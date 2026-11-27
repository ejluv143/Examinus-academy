@props([
    'forceMode' => null,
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
    class="dimmer-controls flex items-center gap-x-1"
    role="group"
    aria-label="Theme"
>
    <x-dimmer::button theme="default">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.098 19.902a3.75 3.75 0 0 0 5.304 0l6.401-6.402M6.75 21A3.75 3.75 0 0 1 3 17.25V4.125C3 3.504 3.504 3 4.125 3h5.25c.621 0 1.125.504 1.125 1.125v4.072M6.75 21a3.75 3.75 0 0 0 3.75-3.75V8.197M6.75 21h13.125c.621 0 1.125-.504 1.125-1.125v-5.25c0-.621-.504-1.125-1.125-1.125h-4.072M10.5 8.197l2.88-2.88c.438-.439 1.15-.439 1.59 0l3.712 3.713c.439.44.439 1.152 0 1.591l-2.879 2.88M6.75 17.25h.008v.008H6.75v-.008Z" />
        </svg>
    </x-dimmer::button>

    <x-dimmer::button theme="light">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
        </svg>
    </x-dimmer::button>

    <x-dimmer::button theme="dark">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
        </svg>
    </x-dimmer::button>
</div>
