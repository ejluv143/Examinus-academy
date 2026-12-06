<x-app-layout>
    <x-slot name="title">Evaluation · {{ $team->alias }}</x-slot>

    @include('evaluations._sheet', ['embed' => false])
</x-app-layout>
