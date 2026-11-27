<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center rounded-lg bg-on-surface px-space-lg py-2.5 font-label-md text-label-md font-medium text-surface transition-opacity hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 disabled:opacity-60']) }}>
    {{ $slot }}
</button>
