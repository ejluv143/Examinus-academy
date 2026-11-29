@props(['for', 'min' => 12])

{{-- Live strength meter and checklist for the password field with id="{{ $for }}". Advice only: the server enforces the required rules. --}}
<div x-data="passwordStrength('{{ $for }}')" x-cloak class="mt-2" x-show="pw.length > 0" x-transition.duration.200ms aria-live="polite">
    <div class="flex items-center justify-between font-label-md text-label-md">
        <span class="text-secondary">Password strength</span>
        <span class="font-semibold" :class="info?.text" x-text="info?.label"></span>
    </div>
    <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-surface-container-high" role="progressbar" aria-label="Password strength" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="s.percent" :aria-valuetext="info?.label">
        <div class="h-full rounded-full transition-all duration-300" :class="info?.bar" :style="`width: ${s.percent}%`"></div>
    </div>

    <ul class="mt-space-xs space-y-1 font-body-sm text-body-sm">
        <li class="flex items-center gap-space-xs" :class="c.length ? 'text-emerald-700' : 'text-secondary'">
            <span class="material-symbols-outlined text-[16px]" x-text="c.length ? 'check_circle' : 'radio_button_unchecked'"></span>
            <span>At least {{ $min }} characters <span class="text-outline" x-show="!c.length" x-text="`(${pw.length} of {{ $min }}, ${left} to go)`"></span></span>
        </li>
        <li class="flex items-center gap-space-xs" :class="c.letter ? 'text-emerald-700' : 'text-secondary'">
            <span class="material-symbols-outlined text-[16px]" x-text="c.letter ? 'check_circle' : 'radio_button_unchecked'"></span><span>A letter</span>
        </li>
        <li class="flex items-center gap-space-xs" :class="c.number ? 'text-emerald-700' : 'text-secondary'">
            <span class="material-symbols-outlined text-[16px]" x-text="c.number ? 'check_circle' : 'radio_button_unchecked'"></span><span>A number</span>
        </li>
        <li class="flex items-center gap-space-xs" :class="c.special ? 'text-emerald-700' : 'text-secondary'">
            <span class="material-symbols-outlined text-[16px]" x-text="c.special ? 'check_circle' : 'radio_button_unchecked'"></span><span>A special character, like ! @ # $ % (recommended)</span>
        </li>
        <li class="flex items-center gap-space-xs" :class="c.mixed ? 'text-emerald-700' : 'text-secondary'">
            <span class="material-symbols-outlined text-[16px]" x-text="c.mixed ? 'check_circle' : 'radio_button_unchecked'"></span><span>Upper and lower case letters (recommended)</span>
        </li>
    </ul>
    <p class="mt-space-xs font-body-sm text-body-sm text-outline">Tip: a few random words in a row make a long password you can remember. Avoid names, "password" and runs like 1234.</p>
</div>
