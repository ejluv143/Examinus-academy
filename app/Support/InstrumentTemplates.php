<?php

namespace App\Support;

use App\Models\Instrument;

/**
 * Starter content for the three standard forms, following the school's model documents:
 * the Functional Test Case Form, the Usability Test and Appendix E (Research Instruments, built on ISO/IEC 25010).
 * Everything here is a starting point the team edits for its own system.
 */
class InstrumentTemplates
{
    /** The five-point agreement scale used by every questionnaire. */
    public const SCALE = [5 => 'Strongly Agree', 4 => 'Agree', 3 => 'Neutral', 2 => 'Disagree', 1 => 'Strongly Disagree'];

    /** The mean ranges and their reading, the same on all three forms. */
    public const INTERPRETATION = [
        [5, '4.50–5.00', 'Strongly Agree', 'Highly Acceptable'],
        [4, '3.50–4.49', 'Agree', 'Acceptable'],
        [3, '2.50–3.49', 'Neutral', 'Moderately Acceptable'],
        [2, '1.50–2.49', 'Disagree', 'Slightly Acceptable'],
        [1, '1.00–1.49', 'Strongly Disagree', 'Not Acceptable'],
    ];

    /** ISO/IEC 25010 characteristics a team may add to Appendix E.1 on top of the five the model document uses. */
    public const ISO_EXTRA = [
        'Compatibility' => ['The system works correctly alongside the other software and devices it must be used with.', 'The system exchanges information with other systems or files without loss or errors.'],
        'Maintainability' => ['The system is organized so that problems can be found and corrected without affecting other functions.', 'The system can be updated or extended with little effort.'],
        'Portability (Flexibility)' => ['The system works the same way on different browsers and devices.', 'The system can be installed or moved to another environment without major changes.'],
    ];

    public static function title(string $type): string
    {
        return Instrument::TYPES[$type] ?? $type;
    }

    /** @return array<string, mixed> */
    public static function defaults(string $type, string $system): array
    {
        return match ($type) {
            'functional' => self::functional($system),
            'usability' => self::usability($system),
            'research' => self::research($system),
            default => throw new \InvalidArgumentException("Unknown instrument type: {$type}"),
        };
    }

    /** @return array<string, mixed> */
    public static function blankCase(string $module, int $n): array
    {
        return ['id' => sprintf('TC-%s-%02d', $module, $n), 'module' => '', 'preconditions' => '', 'steps' => '', 'expected' => '', 'actual' => '', 'status' => '', 'notes' => ''];
    }

    /** @return array<string, mixed> */
    private static function functional(string $system): array
    {
        $case = fn (int $n, string $module, string $pre, string $steps, string $expected) => ['id' => sprintf('TC-AUTH-%02d', $n), 'module' => $module, 'preconditions' => $pre, 'steps' => $steps, 'expected' => $expected, 'actual' => '', 'status' => '', 'notes' => ''];

        return [
            'system' => $system,
            'basis' => 'The test cases follow the final manuscript (Chapters 1–3): the functional scope, the process and business rules, and the Chapter 3 sequence, activity and network diagrams.',
            'session' => ['test_date' => '', 'testers' => '', 'version' => '', 'url' => '', 'browser' => '', 'network' => [], 'test_data' => ''],
            'setup' => [
                ['component' => 'Server', 'setup' => ''],
                ['component' => 'Client devices', 'setup' => ''],
                ['component' => 'Browser', 'setup' => 'Latest version of a modern browser (record in Session Details)'],
                ['component' => 'Test accounts', 'setup' => 'One account per role'],
                ['component' => 'Sample data', 'setup' => ''],
                ['component' => 'Email', 'setup' => ''],
            ],
            'modules' => [[
                'code' => 'AUTH', 'name' => 'User Authentication',
                'cases' => [
                    $case(1, 'Authentication (login)', 'A user account exists. The system is reachable.', '1) Open the login page. 2) Enter a valid email and password. 3) Click Login.', 'System authenticates the user and shows the dashboard with a menu based on the role.'),
                    $case(2, 'Authentication (invalid login)', 'The system is running. The login page is open.', '1) Enter a registered email with a wrong password. 2) Click Login.', 'System rejects the login, shows an error message, and keeps the user on the login page.'),
                    $case(3, 'Role-based access', 'Accounts exist for each role.', '1) Log in as each role in turn. 2) Note the menu and pages each one can open.', 'Each role sees and opens only its permitted modules.'),
                    $case(4, 'Session management (logout)', 'User is logged in.', '1) Click Logout. 2) Press the browser Back button.', 'Session ends and the login page is shown. Back does not restore the session.'),
                ],
            ]],
            'log' => [
                ['component' => 'Login and role authorization', 'i1' => '', 'i2' => '', 'i3' => '', 'notes' => ''],
            ],
            'signoff' => [
                ['role' => 'Tester', 'name' => '', 'date' => ''],
                ['role' => 'Validator (client or end user)', 'name' => '', 'date' => ''],
                ['role' => 'Project Adviser', 'name' => '', 'date' => ''],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function usability(string $system): array
    {
        $statements = [
            'The system interface is clear and understandable.',
            'The menus, buttons, and navigation are easy to understand and use.',
            'I can easily identify where to go to perform tasks related to my assigned role.',
            'The information displayed on the pages and dashboard is organized and understandable.',
            'The labels, instructions, and messages help me understand what action to take.',
            'I can complete the tasks assigned to my role without unnecessary steps.',
            'When I make an error, the system provides understandable feedback or a way to correct it.',
            'I feel confident using the system to perform my assigned tasks.',
        ];

        return [
            'system' => $system,
            'institution' => 'San Isidro College',
            'participant' => ['name' => '', 'date' => '', 'role' => '', 'device' => '', 'facilitator' => ''],
            'purpose' => "This usability test evaluates how easily intended users can understand, navigate, and perform tasks in the {$system}. It focuses on the Usability (Interaction Capability) characteristic of ISO/IEC 25010.",
            'roles' => [[
                'name' => 'User', 'prefix' => 'U',
                'tasks' => [
                    ['id' => 'U1', 'scenario' => 'Log in using the test account provided.', 'expected' => 'Participant reaches the dashboard.', 'result' => '', 'difficulty' => '', 'comments' => ''],
                    ['id' => 'U2', 'scenario' => '', 'expected' => '', 'result' => '', 'difficulty' => '', 'comments' => ''],
                ],
            ]],
            'statements' => array_map(fn ($t) => ['text' => $t, 'rating' => null], $statements),
            'comments' => ['easiest' => '', 'difficult' => '', 'improve' => '', 'other' => ''],
            'notes' => '',
            'signoff' => ['facilitator' => '', 'facilitator_date' => '', 'participant' => '', 'participant_date' => ''],
        ];
    }

    /** @return array<string, mixed> */
    private static function research(string $system): array
    {
        $group = fn (string $name, array $texts) => ['name' => $name, 'statements' => array_map(fn ($t) => ['text' => $t, 'rating' => null], $texts)];
        $row = fn (string $tx, string $by, string $expected) => ['transaction' => $tx, 'by' => $by, 'expected' => $expected, 'result' => '', 'remarks' => ''];

        return [
            'system' => $system,
            'e1' => [
                'respondent' => '', 'role' => '', 'date' => '',
                'groups' => [
                    $group('Functional Suitability', [
                        'The system provides the necessary functions for its intended users.',
                        'The functions work correctly according to the stated requirements.',
                        'The system produces correct and accurate results.',
                        'The system correctly applies the rules and computations it is meant to apply.',
                        'The system generates the required reports based on recorded information.',
                    ]),
                    $group('Performance Efficiency', [
                        'The system loads its pages and modules within a reasonable amount of time.',
                        'The system processes records efficiently.',
                        'The system retrieves stored records efficiently.',
                        'The system generates summaries and reports without unnecessary delays.',
                    ]),
                    $group('Usability (Interaction Capability)', [
                        'The system interface is clear and understandable.',
                        'The menus, buttons, and navigation are easy to understand and use.',
                        'It is easy to perform tasks in the system according to my assigned role.',
                        'The information displayed on the dashboard is organized and understandable.',
                        'The system provides clear messages or feedback after I perform an action.',
                    ]),
                    $group('Security', [
                        'The system requires users to log in before accessing its functions.',
                        'The system restricts access to records based on the user\'s assigned role.',
                        'The system prevents unauthorized users from accessing restricted information and functions.',
                        'The system records user activities to support monitoring and accountability.',
                        'The system applies appropriate security mechanisms to protect stored information.',
                    ]),
                    $group('Reliability', [
                        'The system performs its intended functions consistently.',
                        'The system maintains the accuracy and consistency of recorded information.',
                        'The system properly saves information entered by authorized users.',
                        'The system produces consistent results when processing the same valid information.',
                        'The system\'s backup mechanism supports the recovery of stored records.',
                    ]),
                ],
            ],
            'e2' => [
                'respondent' => '', 'role' => '', 'date' => '', 'recorded_by' => '', 'verified_by' => '',
                'tasks' => [
                    ['code' => 'T1', 'task' => '', 'manual' => ['t' => ['', '', ''], 'errors' => '', 'checked' => ''], 'system' => ['t' => ['', '', ''], 'errors' => '', 'checked' => '']],
                    ['code' => 'T2', 'task' => '', 'manual' => ['t' => ['', '', ''], 'errors' => '', 'checked' => ''], 'system' => ['t' => ['', '', ''], 'errors' => '', 'checked' => '']],
                ],
            ],
            'e3' => [
                'respondent' => '', 'role' => '', 'date' => '', 'remarks' => '',
                'groups' => [
                    $group('Real-Time Monitoring', [
                        'I can see the current status of a record or case at any time.',
                        'The dashboard shows up-to-date information.',
                        'The progress of a process can be checked without asking the office concerned.',
                        'Changes in status are shown in the system as soon as they are made.',
                    ]),
                    $group('Automated Reporting', [
                        'Forms and summaries are generated without manual computation.',
                        'Summaries and reports are produced quickly when needed.',
                        'Notifications promptly inform me of submissions and status changes.',
                        'Reports generated by the system are consistent with the recorded data.',
                    ]),
                    $group('Administrative Oversight and Accountability', [
                        'Every action on a record (submission, update, status change) can be traced to the user who made it.',
                        'Access to records is limited to authorized users.',
                        'The office concerned can monitor submissions and pending items in one place.',
                        'Records cannot be changed without leaving a record of the change.',
                    ]),
                    $group('Consistency and Fairness', [
                        'Decisions are made consistently based on the official rules.',
                        'Cases with the same details receive the same result.',
                        'A case that requires a follow-up step is closed only after that step is completed.',
                        'The system reduces the chance of lost, incomplete, or altered records.',
                    ]),
                ],
            ],
            'e4' => [
                'checked_by' => '', 'verified_by' => '',
                'rows' => [
                    $row('Successful login', 'Any user', 'Logged'),
                    $row('Failed login (wrong password)', 'Any user', 'Logged'),
                    $row('Create a record', '', 'Logged'),
                    $row('Edit a record', '', 'Logged'),
                    $row('Delete or withdraw a record', '', 'Logged'),
                    $row('Change the status of a record', '', 'Logged'),
                    $row('Open the records of another user\'s class or group', '', 'Blocked'),
                    $row('Open an administrator page without the permission', '', 'Blocked'),
                    $row('Open a page without logging in', 'Not logged in', 'Blocked'),
                ],
            ],
        ];
    }
}
