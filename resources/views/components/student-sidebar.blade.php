@php
    $items = [
        ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'student.dashboard', 'match' => 'student.dashboard'],
        ['label' => 'My Team', 'icon' => 'groups', 'route' => 'student.team.show', 'match' => 'student.team.*'],
        ['label' => 'Projects', 'icon' => 'folder_open', 'route' => 'student.projects.index', 'match' => ['student.projects.*', 'student.project.*', 'student.submissions.*', 'student.instruments.*', 'student.documents.*', 'student.consultations.*', 'student.journal.*', 'student.peer-evaluation.*', 'student.diagrams.*']],
        ['label' => 'Announcements', 'icon' => 'campaign', 'route' => 'notices.index', 'match' => 'notices.*'],
        ['label' => 'Settings', 'icon' => 'settings', 'route' => 'settings', 'match' => 'settings'],
    ];
@endphp

@php
    // The research assistant, in order: a tool with a group opens under that group's heading, the rest stand alone with a one-line help.
    $helps = [];
    $assistant = [];
    foreach (\App\Support\AssistantTools::ALL as $key => [$title, , $group]) {
        $leaf = ['label' => $title, 'help' => $helps[$key] ?? null, 'route' => 'student.assistant.show', 'params' => ['tool' => $key], 'soon' => ! in_array($key, \App\Support\AssistantTools::LIVE, true)];
        if (! $group) {
            $assistant[] = $leaf;
        } elseif (($i = collect($assistant)->search(fn ($e) => ($e['label'] ?? null) === $group)) !== false) {
            $assistant[$i]['children'][] = $leaf;
        } else {
            $assistant[] = ['label' => $group, 'children' => [$leaf]];
        }
    }
@endphp

<x-sidebar-shell :items="$items" section="Student" label="Student navigation" :assistant="$assistant" />
