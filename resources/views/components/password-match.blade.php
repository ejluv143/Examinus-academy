@props(['for', 'confirm'])

{{-- Live "passwords match" hint under the confirm field. Advice only: the server still checks the confirmation. --}}
<p x-data="passwordMatch('{{ $for }}', '{{ $confirm }}')" x-cloak x-show="state !== 'empty'" x-transition.opacity.duration.150ms aria-live="polite" class="mt-1 flex items-center gap-space-xs font-body-sm text-body-sm"
   :class="{ 'text-emerald-700': state === 'match', 'text-rose-700': state === 'mismatch', 'text-secondary': state === 'partial' }">
    <span class="material-symbols-outlined text-[16px]" x-text="state === 'match' ? 'check_circle' : (state === 'mismatch' ? 'cancel' : 'more_horiz')"></span>
    <span x-text="state === 'match' ? 'Passwords match' : (state === 'mismatch' ? 'Passwords do not match' : 'Keep typing: so far it matches')"></span>
</p>
