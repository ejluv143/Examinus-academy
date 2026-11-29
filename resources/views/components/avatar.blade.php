@props(['user', 'size' => 'h-8 w-8', 'text' => 'text-label-md'])

{{-- A person's photo, or their initial on a coloured circle when they have none. --}}
@if ($user->avatar_path)
    <img src="{{ route('avatar', [$user, 'v' => substr(md5($user->avatar_path), 0, 8)]) }}" alt="" loading="lazy" {{ $attributes->merge(['class' => "$size shrink-0 rounded-full object-cover"]) }}>
@else
    <span {{ $attributes->merge(['class' => "$size flex shrink-0 items-center justify-center rounded-full bg-primary-container font-label-md $text font-semibold text-on-primary"]) }} aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
@endif
