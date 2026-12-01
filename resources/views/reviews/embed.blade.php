{{-- The review workspace without the app's menus, shown inside the team page's document panel. --}}
<x-embed-layout :title="$document->deliverable->value.' · '.$team->alias">
    @include('reviews._workspace', ['embed' => true])
</x-embed-layout>
