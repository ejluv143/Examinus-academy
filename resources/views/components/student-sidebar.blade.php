@php
    $items = [
        ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'student.dashboard', 'match' => 'student.dashboard'],
        ['label' => 'My Team', 'icon' => 'groups', 'route' => 'student.team.show', 'match' => 'student.team.*'],
        ['label' => 'Projects', 'icon' => 'folder_open', 'route' => 'student.projects.index', 'match' => ['student.projects.*', 'student.project.*', 'student.submissions.*', 'student.instruments.*', 'student.documents.*', 'student.consultations.*', 'student.journal.*', 'student.peer-evaluation.*', 'student.diagrams.*']],
        ['label' => 'Announcements', 'icon' => 'campaign', 'route' => 'notices.index', 'match' => 'notices.*'],
        ['label' => 'Settings', 'icon' => 'settings', 'route' => 'settings', 'match' => 'settings'],
    ];
@endphp

<x-sidebar-shell :items="$items" section="Student" label="Student navigation" />
