@php
    $items = [
        ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'student.dashboard', 'match' => 'student.dashboard'],
        ['label' => 'My Team', 'icon' => 'groups', 'route' => 'student.team.show', 'match' => 'student.team.*'],
        ['label' => 'Proposal', 'icon' => 'description', 'route' => 'student.project.show', 'match' => 'student.project.*'],
        ['label' => 'Submissions', 'icon' => 'upload_file', 'route' => 'student.submissions.index', 'match' => 'student.submissions.*'],
        ['label' => 'Test & Research Forms', 'icon' => 'fact_check', 'route' => 'student.instruments.index', 'match' => 'student.instruments.*'],
        ['label' => 'My Documents', 'icon' => 'article', 'route' => 'student.documents.index', 'match' => 'student.documents.*'],
        ['label' => 'Consultations', 'icon' => 'event_available', 'route' => 'student.consultations.index', 'match' => 'student.consultations.*'],
        ['label' => 'Progress Journal', 'icon' => 'edit_note', 'route' => 'student.journal.index', 'match' => 'student.journal.*'],
        ['label' => 'Peer Evaluation', 'icon' => 'reviews', 'route' => 'student.peer-evaluation.index', 'match' => 'student.peer-evaluation.*'],
        ['label' => 'Diagrams', 'icon' => 'account_tree', 'route' => 'student.diagrams.index', 'match' => 'student.diagrams.*'],
        ['label' => 'Announcements', 'icon' => 'campaign', 'route' => 'notices.index', 'match' => 'notices.*'],
        ['label' => 'Settings', 'icon' => 'settings', 'route' => 'settings', 'match' => 'settings'],
    ];
@endphp

<x-sidebar-shell :items="$items" section="Student" label="Student navigation" />
