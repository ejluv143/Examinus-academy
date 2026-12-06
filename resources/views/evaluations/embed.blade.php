{{-- The score sheet without the app's menus, shown inside the team page's score sheet panel. --}}
<x-embed-layout :title="'Evaluation · '.$team->alias">
    @include('evaluations._sheet', ['embed' => true])
</x-embed-layout>
