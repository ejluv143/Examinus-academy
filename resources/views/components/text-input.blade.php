@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'block w-full rounded-lg border-0 bg-surface-container-lowest px-3 py-2.5 font-body-md text-body-md text-on-surface ring-1 ring-inset ring-outline-variant placeholder:text-outline focus:ring-2 focus:ring-primary disabled:opacity-60']) }}>
