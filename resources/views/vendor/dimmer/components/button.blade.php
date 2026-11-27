@props([
    'theme',
])

{{-- Published from awcodes/dimmer and restyled with the app's own tokens, so the active state follows every theme. --}}
<button
    aria-label="{{ trans('dimmer::dimmer.' . $theme) }}"
    title="{{ trans('dimmer::dimmer.' . $theme) }}"
    type="button"
    x-bind:aria-pressed="dimmerTheme === @js($theme)"
    x-bind:class="dimmerTheme === @js($theme) ? 'bg-surface-container-lowest text-primary shadow-sm ring-1 ring-outline-variant/40' : 'text-on-surface-variant hover:bg-surface-container-lowest/60'"
    x-on:click="(dimmerTheme = @js($theme))"
    class="flex justify-center rounded-lg p-2 outline-none transition duration-75"
>
    {{ $slot }}
</button>
