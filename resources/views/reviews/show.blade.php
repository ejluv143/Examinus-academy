<x-app-layout>
    <x-slot name="title">{{ $document->deliverable->value }} · {{ $team->alias }}</x-slot>

    @include('reviews._workspace', ['embed' => false])
</x-app-layout>
