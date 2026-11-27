@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-lg bg-emerald-50 px-space-md py-space-sm font-body-sm text-body-sm text-emerald-800 ring-1 ring-emerald-200']) }} role="status">
        {{ $status }}
    </div>
@endif
