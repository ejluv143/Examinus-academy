{{-- Password field with a show/hide (eye) button. Pass the same attributes as x-text-input (wire:model, id, name, autocomplete). --}}
<div x-data="{ show: false }" class="relative mt-1">
    <x-text-input {{ $attributes->merge(['class' => 'pr-11']) }} ::type="show ? 'text' : 'password'" type="password" />
    <button type="button" @click="show = ! show" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-outline hover:text-on-surface" :aria-label="show ? 'Hide password' : 'Show password'" :aria-pressed="show">
        <span class="material-symbols-outlined text-[20px]" x-text="show ? 'visibility_off' : 'visibility'">visibility</span>
    </button>
</div>
