<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center rounded-lg bg-surface-container px-space-lg py-2.5 font-label-md text-label-md font-medium text-on-surface transition-colors hover:bg-surface-container-high focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-60']) }}>
    {{ $slot }}
</button>
