@php
    $roleValue = auth()->user()->role->value;
    // Route name => null until that page exists. Role filtering comes with roles (phase 1).
    $items = [
        ['label' => 'Overview',          'icon' => 'dashboard',           'route' => 'dashboard'],
        ['label' => 'Projects',          'icon' => 'folder',              'route' => 'projects.index', 'match' => 'projects.*', 'permission' => 'projects.view'],
        ['label' => 'Document Reviews',  'icon' => 'find_in_page',        'route' => 'reviews.index', 'match' => 'reviews.*', 'permission' => 'reviews.view'],
        ['label' => 'Diagrams',          'icon' => 'account_tree',        'route' => 'diagrams.index', 'match' => 'diagrams.*', 'permission' => 'diagrams.view'],
        ['label' => 'Assign Advisers',   'icon' => 'supervisor_account',  'route' => 'advisers.index', 'permission' => 'advisers.assign'],
        ['label' => 'Panel Assignments', 'icon' => 'group',               'route' => 'panels.index', 'match' => 'panels.*', 'permission' => 'panels.manage'],
        ['label' => 'Defense Schedules', 'icon' => 'calendar_today',      'route' => 'schedule.index', 'permission' => 'schedule.view'],
        ['label' => 'Evaluations',       'icon' => 'assignment_turned_in','route' => 'evaluations.index', 'match' => 'evaluations.*', 'permission' => 'evaluations.view'],
        ['label' => 'Evaluation Criteria', 'icon' => 'rule', 'route' => 'criteria.index', 'match' => 'criteria.*', 'permission' => 'criteria.manage'],
        ['label' => 'Approvals',         'icon' => 'check_circle',        'route' => 'approvals.index', 'match' => 'approvals.*', 'permission' => 'approvals.manage'],
        ['label' => 'Announcements', 'icon' => 'campaign', 'route' => 'announcements.index', 'match' => 'announcements.*', 'permission' => 'announcements.manage'],
        ['label' => 'Reports',           'icon' => 'bar_chart',           'route' => 'reports.index', 'match' => 'reports.*', 'permission' => 'reports.view'],
        ['label' => 'Settings',          'icon' => 'settings',            'route' => 'settings'],
    ];

    // A super admin runs the system, not the capstone work: accounts, the audit log and reports only.
    if ($roleValue === 'super_admin') {
        $items = [
            ['label' => 'Super Admin', 'icon' => 'shield_person',   'route' => 'super-admin.dashboard'],
            ['label' => 'Accounts',    'icon' => 'manage_accounts', 'route' => 'super-admin.users.index', 'match' => 'super-admin.users.*'],
            ['label' => 'Roles & Permissions', 'icon' => 'admin_panel_settings', 'route' => 'super-admin.permissions.index'],
            ['label' => 'Terms',       'icon' => 'event_note',      'route' => 'super-admin.terms.index'],
            ['label' => 'Audit Log',   'icon' => 'history',         'route' => 'super-admin.audit.index'],
            ['label' => 'System Health', 'icon' => 'monitor_heart', 'route' => 'super-admin.system'],
            ['label' => 'Missing Files', 'icon' => 'folder_off', 'route' => 'super-admin.missing-files.index'],
            ['label' => 'Logs',        'icon' => 'terminal',        'route' => 'super-admin.logs.index'],
            ['label' => 'Reports',     'icon' => 'bar_chart',       'route' => 'reports.index', 'match' => 'reports.*', 'permission' => 'reports.view'],
            ['label' => 'Settings',    'icon' => 'settings',        'route' => 'settings'],
        ];
    }

    // A teacher in panel mode: the defenses they sit on, the teams behind them and the score sheets.
    $panelMode = \App\Support\FacultyMode::isPanel(auth()->user());
    if ($panelMode) {
        $items = [
            ['label' => 'Panel Overview',   'icon' => 'dashboard',      'route' => 'dashboard'],
            ['label' => 'Panel Teams',      'icon' => 'groups',         'route' => 'projects.index', 'match' => 'projects.*', 'permission' => 'projects.view'],
            ['label' => 'Defense Schedule', 'icon' => 'calendar_today', 'route' => 'schedule.index', 'permission' => 'schedule.view'],
            ['label' => 'Score Sheets',     'icon' => 'assignment_turned_in', 'route' => 'evaluations.index', 'match' => 'evaluations.*', 'permission' => 'evaluations.view'],
            ['label' => 'Announcements', 'icon' => 'campaign', 'route' => 'notices.index', 'match' => 'notices.*'],
            ['label' => 'Settings',         'icon' => 'settings',       'route' => 'settings'],
        ];
    }

    // An adviser works with their own teams only: no coordinator tools and none of the mockup screens.
    $adviserMode = \App\Support\FacultyMode::isAdviser(auth()->user());
    if ($adviserMode && $roleValue !== 'super_admin') {
        $items = [
            ['label' => 'Overview',         'icon' => 'dashboard',      'route' => 'dashboard'],
            ['label' => 'Projects',         'icon' => 'folder',         'route' => 'projects.index', 'match' => 'projects.*', 'permission' => 'projects.view'],
            ['label' => 'Document Reviews', 'icon' => 'find_in_page',   'route' => 'reviews.index', 'match' => 'reviews.*', 'permission' => 'reviews.view'],
            ['label' => 'Form Reviews',     'icon' => 'fact_check',     'route' => 'instrument-reviews.index', 'match' => 'instrument-reviews.*'],
            ['label' => 'Diagrams',         'icon' => 'account_tree',   'route' => 'diagrams.index', 'match' => 'diagrams.*', 'permission' => 'diagrams.view'],
            ['label' => 'Journals',         'icon' => 'edit_note',      'route' => 'journals.index', 'match' => 'journals.*'],
            ['label' => 'Consultations',    'icon' => 'event_available','route' => 'consultations.index', 'match' => 'consultations.*'],
            ['label' => 'Defense Schedule', 'icon' => 'calendar_today', 'route' => 'schedule.index', 'permission' => 'schedule.view'],
            ['label' => 'Evaluations',      'icon' => 'assignment_turned_in', 'route' => 'evaluations.index', 'match' => 'evaluations.*', 'permission' => 'evaluations.view'],
            ['label' => 'Assign Advisers',  'icon' => 'supervisor_account', 'route' => 'advisers.index', 'permission' => 'advisers.assign'],
            ['label' => 'Panel Assignments', 'icon' => 'group',         'route' => 'panels.index', 'match' => 'panels.*', 'permission' => 'panels.manage'],
            ['label' => 'Evaluation Criteria', 'icon' => 'rule',        'route' => 'criteria.index', 'match' => 'criteria.*', 'permission' => 'criteria.manage'],
            ['label' => 'Approvals',        'icon' => 'check_circle',   'route' => 'approvals.index', 'match' => 'approvals.*', 'permission' => 'approvals.manage'],
            ['label' => 'Announcements', 'icon' => 'campaign', 'route' => 'announcements.index', 'match' => 'announcements.*', 'permission' => 'announcements.manage'],
            ['label' => 'Reports',          'icon' => 'bar_chart',      'route' => 'reports.index', 'match' => 'reports.*', 'permission' => 'reports.view'],
            ['label' => 'Announcements', 'icon' => 'campaign', 'route' => 'notices.index', 'match' => 'notices.*'],
            ['label' => 'Settings',         'icon' => 'settings',       'route' => 'settings'],
        ];
    }
@endphp

<x-sidebar-shell :items="$items" :section="$roleValue === 'super_admin' ? 'Administration' : ($panelMode ? 'Panel' : ($adviserMode ? 'Adviser' : 'Capstone Management'))" label="Main navigation" />
