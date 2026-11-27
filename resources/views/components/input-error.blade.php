@props(['messages'])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'font-body-sm text-body-sm text-rose-600 space-y-1']) }} role="alert">
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
