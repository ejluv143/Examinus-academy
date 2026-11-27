<?php

namespace App\Support;

/**
 * The nine product quality characteristics of the SIC "Capstone Project Review Guide: Software Product Quality
 * Evaluation Based on ISO/IEC 25010:2023", with the guide's proposed weights, its practical interpretation, the
 * review checklist and the suggested evidence. The coordinator can load these as a starting point and revise them.
 */
class IsoQualityCriteria
{
    /** The guide's 1 to 5 rating scale. */
    public const SCALE = [
        5 => ['Excellent', 'Requirements are fully satisfied, thoroughly tested, and supported by strong evidence.'],
        4 => ['Very Good', 'Requirements are substantially satisfied; only minor issues remain.'],
        3 => ['Satisfactory', 'Core requirements are met, but some limitations or defects remain.'],
        2 => ['Needs Improvement', 'Significant gaps exist and corrective action is required.'],
        1 => ['Poor', 'Major requirements are not met or credible evidence is lacking.'],
    ];

    /** @return list<array{label: string, weight: float, description: string, checklist: list<string>, evidence: string}> */
    public static function all(): array
    {
        return [
            ['label' => 'Functional suitability', 'weight' => 20, 'description' => 'The system provides the required functions and produces correct results.',
                'checklist' => ['All stated objectives and approved requirements are implemented.', 'Required modules, forms, reports, and workflows operate correctly.', 'Calculations, business rules, and generated reports are accurate.', 'Input validation prevents invalid, incomplete, or inconsistent transactions.', 'Search, filtering, sorting, and other required features return correct results.', 'User roles and permissions match approved requirements.'],
                'evidence' => 'Requirements traceability matrix, test cases, expected-versus-actual results, sample transactions, and live demonstration.'],
            ['label' => 'Performance efficiency', 'weight' => 10, 'description' => 'The system performs within defined time and resource limits.',
                'checklist' => ['Common operations respond within an acceptable, defined time.', 'The system remains responsive under the expected number of concurrent users.', 'Reports and larger datasets are processed without unreasonable delays.', 'CPU, memory, network, battery, or other relevant resource use is appropriate.', 'Performance has been measured using a documented and repeatable scenario.'],
                'evidence' => 'Response-time measurements, load-test results, resource monitoring, and test logs.'],
            ['label' => 'Compatibility', 'weight' => 5, 'description' => 'The system exchanges information and operates with other products, systems, or components as required.',
                'checklist' => ['The system works in the intended browsers, operating systems, devices, or hardware.', 'Required APIs, databases, external services, and hardware integrations work correctly.', 'Information exchanged between components remains accurate and complete.', 'Integration failures are handled without corrupting records.', 'The system coexists with other applications in the intended environment.'],
                'evidence' => 'Compatibility matrix, API and integration tests, integration logs, and device/browser demonstrations.'],
            ['label' => 'Interaction capability', 'weight' => 10, 'description' => 'Intended users can interact with the system effectively and appropriately.',
                'checklist' => ['Navigation, labels, buttons, forms, and instructions are understandable.', 'Intended users can complete key tasks without unnecessary difficulty.', 'Error messages explain the problem and how to correct it.', 'The interface accommodates the intended users and relevant accessibility needs.', 'The system provides appropriate feedback for successful and unsuccessful actions.', 'Help, guidance, or onboarding is available where needed.'],
                'evidence' => 'Usability test results, task-completion observations, user feedback, and interface inspection.'],
            ['label' => 'Reliability', 'weight' => 10, 'description' => 'The system performs consistently and maintains or restores operation under specified conditions.',
                'checklist' => ['The system performs consistently during repeated use.', 'Transactions are saved correctly and are not unintentionally duplicated.', 'Unexpected errors are handled appropriately.', 'Data can be recovered after an interruption where required.', 'Backup and restoration procedures have been tested.', 'Network, device, or service interruptions are handled appropriately.'],
                'evidence' => 'Repeated test runs, error logs, recovery tests, backup/restore records, and transaction verification.'],
            ['label' => 'Security', 'weight' => 15, 'description' => 'The system protects information and functions against unauthorized access, use, disclosure, modification, or destruction.',
                'checklist' => ['Authentication is implemented where required.', 'Role-based access controls prevent unauthorized actions and data access.', 'Sensitive data is protected in storage and in transit, as appropriate.', 'Sessions, passwords, and account recovery are handled securely.', 'Inputs are tested against relevant vulnerabilities, such as SQL injection and cross-site scripting.', 'Security-relevant activities are logged appropriately.', 'Personal information is collected, used, retained, and disclosed only for justified and authorized purposes.'],
                'evidence' => 'Permission tests, security test cases, configuration review, access logs, and applicable privacy documentation.'],
            ['label' => 'Maintainability', 'weight' => 10, 'description' => 'The system can be analyzed, modified, tested, and maintained efficiently.',
                'checklist' => ['Source code is organized into understandable modules.', 'Naming conventions and coding standards are reasonably consistent.', 'Configuration values and secrets are separated from source code.', 'Technical documentation explains architecture, setup, dependencies, and maintenance.', 'Automated or repeatable tests support future changes.', 'Developers can identify, isolate, and correct defects.', 'Source code and deployment files are version-controlled.'],
                'evidence' => 'Source-code review, repository history, architecture diagrams, test files, and installation/maintenance documentation.'],
            ['label' => 'Flexibility', 'weight' => 10, 'description' => 'The system can adapt, scale, or be deployed in different environments within defined requirements.',
                'checklist' => ['The system can be configured without unnecessary source-code changes.', 'Additional users, records, or transactions can be accommodated within defined limits.', 'New features can be added without extensive restructuring.', 'The system can be installed or deployed in the intended environment.', 'Data export, migration, or recovery to another environment is possible where required.'],
                'evidence' => 'Configuration demonstration, deployment test, scalability results, migration test, and architecture review.'],
            ['label' => 'Safety', 'weight' => 10, 'description' => 'The system identifies and reduces risks that could lead to unacceptable consequences or harm.',
                'checklist' => ['Risks associated with system failure or incorrect output have been identified.', 'Critical operations include appropriate validation and safeguards.', 'Warnings are provided for dangerous, irreversible, or high-impact actions.', 'Failures lead to a safe state rather than uncontrolled or harmful behavior.', 'Hardware, sensor, or automation integrations have suitable risk controls where applicable.'],
                'evidence' => 'Risk assessment, failure-mode tests, warning demonstrations, and documented mitigation measures.'],
        ];
    }

    /** Questions the guide suggests asking at a defense. */
    public const QUESTIONS = [
        'Requirements and testing' => ['How did you verify that each stated objective was implemented?', 'Can you demonstrate a test case that failed and explain how you resolved it?', 'What are the known limitations of the current system?'],
        'Data integrity and reliability' => ['What happens if the system loses its connection during a transaction?', 'How do you prevent duplicate records or incorrect computations?', 'Have you tested restoring a backup, rather than only creating backups?'],
        'Security and privacy' => ["Can a user access another role's restricted data by changing a URL or request?", 'How are passwords, sensitive information, and system credentials protected?', 'What personal information is collected, why is it necessary, and who can access it?'],
        'Maintainability and deployment' => ['Can another developer install and maintain the system using your documentation?', 'How would you introduce a new module without breaking existing functionality?', 'Who will maintain the system after the proponents graduate?'],
    ];
}
