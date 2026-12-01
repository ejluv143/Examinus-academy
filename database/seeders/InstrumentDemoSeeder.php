<?php

namespace Database\Seeders;

use App\Models\Instrument;
use App\Models\Term;
use App\Models\User;
use App\Support\InstrumentTemplates;
use Illuminate\Database\Seeder;

/**
 * Local only: a complete set of the three test and research forms, shared with the adviser, for the demo team
 * (the one Demo Student leads). Run with: php artisan db:seed --class=InstrumentDemoSeeder
 */
class InstrumentDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('The demo forms are for local and testing only; nothing was created.');

            return;
        }

        $student = User::where('email', 'student@example.test')->first();
        $team = $student && ($term = Term::current()) ? $student->currentTeam($term) : null;
        if (! $team) {
            $this->command?->warn('Demo Student has no team yet; run the main seeder first.');

            return;
        }

        $system = $team->project?->title ?: 'Federated Learning for Diagnostics';
        Instrument::where('team_id', $team->id)->where('title', 'like', 'Demo: %')->delete();

        foreach (['functional' => $this->functional($system), 'usability' => $this->usability($system), 'research' => $this->research($system)] as $type => $data) {
            Instrument::create([
                'team_id' => $team->id, 'type' => $type, 'source' => 'app', 'status' => 'final', 'finalized_at' => now(),
                'title' => 'Demo: '.InstrumentTemplates::title($type).' (complete)', 'data' => $data,
                'created_by' => $student->id, 'updated_by' => $student->id,
            ]);
        }
        $this->command?->info('Created the three demo forms for Team '.$team->alias.', shared with the adviser.');
    }

    /** @return array<string, mixed> */
    private function functional(string $system): array
    {
        $d = InstrumentTemplates::defaults('functional', $system);
        $d['session'] = [
            'test_date' => '2026-12-01', 'testers' => 'Demo Student, Test Student Two', 'version' => 'Build 0.9.2 (local test copy), Laravel 13 / PHP 8.3 / MySQL 8.0',
            'url' => 'http://localhost:8000', 'browser' => 'Google Chrome 155 on a Linux desktop',
            'network' => ['School network (wired)'], 'test_data' => 'Anonymized sample patient records from the partner clinic (no real names)',
        ];
        $d['setup'] = [
            ['component' => 'Server', 'setup' => 'Web application on a local Docker host (PHP 8.3, MySQL 8.0), accessed over HTTP for this test'],
            ['component' => 'Client devices', 'setup' => 'Two laptops on the school network and one phone for the responsiveness check'],
            ['component' => 'Browser', 'setup' => 'Google Chrome 155 (recorded in Session Details)'],
            ['component' => 'Test accounts', 'setup' => 'One account per role: Clinician, Data Steward, Administrator'],
            ['component' => 'Sample data', 'setup' => '300 anonymized records split across three simulated clinic nodes'],
            ['component' => 'Email', 'setup' => 'Email through the school mail account; needs internet access'],
        ];

        $case = fn (string $code, int $n, string $fn, string $pre, string $steps, string $exp, string $act, string $status, string $notes = '') => [
            'id' => sprintf('TC-%s-%02d', $code, $n), 'module' => $fn, 'preconditions' => $pre, 'steps' => $steps, 'expected' => $exp, 'actual' => $act, 'status' => $status, 'notes' => $notes,
        ];

        $d['modules'] = [
            ['code' => 'AUTH', 'name' => 'User Authentication', 'cases' => [
                $case('AUTH', 1, 'Authentication (login)', 'A clinician account exists. The system is reachable.', '1) Open the login page. 2) Enter a valid institutional email and password. 3) Click Login.', 'System authenticates the user and shows the clinician dashboard.', 'Logged in with a school email. The clinician dashboard opened with the clinician menu.', 'pass'),
                $case('AUTH', 2, 'Authentication (invalid login)', 'The login page is open.', '1) Enter a registered email with a wrong password. 2) Click Login.', 'System rejects the login, shows an error, and stays on the login page.', 'Rejected with "These credentials do not match our records." The failed attempt was logged.', 'pass'),
                $case('AUTH', 3, 'Role-based access', 'Accounts exist for each role.', '1) Log in as each role. 2) Note the menu and the pages each one can open.', 'Each role sees only its permitted modules.', 'Clinician and Data Steward saw only their own menus. The Administrator saw the full menu.', 'pass'),
                $case('AUTH', 4, 'Session management (logout)', 'User is logged in.', '1) Click Logout. 2) Press the browser Back button.', 'Session ends. Back does not restore the session.', 'Logout returned to the login page and Back showed the login page again.', 'pass'),
            ]],
            ['code' => 'DATA', 'name' => 'Training Data Management', 'cases' => [
                $case('DATA', 1, 'Upload a local dataset', 'Logged in as Data Steward. A valid CSV is ready.', '1) Open Datasets. 2) Choose the CSV. 3) Click Upload.', 'The dataset is validated, saved and listed with its row count.', 'The dataset uploaded and showed 100 rows.', 'pass'),
                $case('DATA', 2, 'Reject an invalid file', 'Logged in as Data Steward.', '1) Upload a .exe file. 2) Upload a CSV with a missing column.', 'Both are refused with a clear message and nothing is saved.', 'The .exe was refused. The CSV with a missing column was accepted and saved with empty values.', 'fail', 'Missing-column check is not implemented. Fix, then retest (see the log).'),
                $case('DATA', 3, 'Anonymization check', 'A dataset with patient names exists.', '1) Open the dataset preview. 2) Look at the identifier columns.', 'Names and identifiers are masked in the preview.', 'Identifiers were hashed and names were removed from the preview.', 'pass'),
            ]],
            ['code' => 'FL', 'name' => 'Federated Training', 'cases' => [
                $case('FL', 1, 'Start a training round', 'Three nodes are online with datasets.', '1) Open Training. 2) Click Start round. 3) Wait for the round to finish.', 'Each node trains locally and the global model is updated.', 'Round 1 finished in 41 seconds and the global accuracy was shown.', 'pass'),
                $case('FL', 2, 'A node goes offline', 'A round is running.', '1) Disconnect one node during the round.', 'The round continues with the remaining nodes and records the dropped node.', 'The round continued with two nodes and the dropped node was listed in the round log.', 'pass'),
                $case('FL', 3, 'Raw data never leaves the node', 'A round has finished.', '1) Open the network log. 2) Check what each node sent.', 'Only model updates are sent, never patient records.', 'Only weight updates were sent. No patient rows appeared in the log.', 'pass'),
            ]],
            ['code' => 'REP', 'name' => 'Reports and Analytics', 'cases' => [
                $case('REP', 1, 'Model performance report', 'At least one round is complete.', '1) Open Reports. 2) Choose Model performance. 3) Click Generate.', 'A report with accuracy, precision and recall per round is shown.', 'The report showed accuracy, precision and recall for each round.', 'pass'),
                $case('REP', 2, 'Export a report to PDF', 'A report is open.', '1) Click Export PDF.', 'A PDF file with the same figures downloads.', 'The PDF downloaded, but the recall column was cut off on the right.', 'fail', 'Screenshot: rep-02-recall-cut.png. Column widths need fixing.'),
            ]],
        ];

        $d['log'] = [
            ['component' => 'Login and role authorization', 'i1' => 'PASS', 'i2' => 'PASS', 'i3' => 'PASS', 'notes' => ''],
            ['component' => 'Dataset upload and validation', 'i1' => 'FAIL', 'i2' => 'FAIL', 'i3' => 'FAIL', 'notes' => 'Missing-column check still missing (DATA-02).'],
            ['component' => 'Federated training round', 'i1' => 'FAIL', 'i2' => 'PASS', 'i3' => 'PASS', 'notes' => 'Dropped nodes crashed the round in iteration 1; fixed in iteration 2.'],
            ['component' => 'Reports and PDF export', 'i1' => 'PASS', 'i2' => 'PASS', 'i3' => 'FAIL', 'notes' => 'Recall column cut off in the PDF (REP-02).'],
        ];
        $d['signoff'] = [
            ['role' => 'Tester', 'name' => 'Demo Student', 'date' => '2026-12-01'],
            ['role' => 'Validator (client or end user)', 'name' => 'Clinic IT in-charge', 'date' => '2026-12-01'],
            ['role' => 'Project Adviser', 'name' => 'Dr. Marcus Vance', 'date' => ''],
        ];

        return $d;
    }

    /** @return array<string, mixed> */
    private function usability(string $system): array
    {
        $d = InstrumentTemplates::defaults('usability', $system);
        $d['participant'] = ['name' => 'P-03 (clinician)', 'date' => '2026-12-01', 'role' => 'Clinician', 'device' => 'Laptop, Google Chrome 155', 'facilitator' => 'Demo Student'];
        $task = fn (string $id, string $scenario, string $expected, string $result, string $difficulty, string $comments) => compact('id', 'scenario', 'expected', 'result', 'difficulty', 'comments');
        $d['roles'] = [
            ['name' => 'Clinician', 'prefix' => 'C', 'tasks' => [
                $task('C1', 'Log in using the test account provided.', 'Participant reaches the clinician dashboard.', 'completed', 'no', 'Found the login fields at once.'),
                $task('C2', 'Find the latest model performance report.', 'Participant opens the report for the latest round.', 'completed', 'no', ''),
                $task('C3', 'Check which clinic nodes took part in the last round.', 'Participant finds the round log and names the nodes.', 'assisted', 'yes', 'Looked in Reports first; hint given to open Training > Rounds.'),
                $task('C4', 'Export the performance report as a PDF.', 'A PDF is downloaded.', 'completed', 'no', 'Noticed the cut-off column but said it was readable.'),
            ]],
            ['name' => 'Administrator', 'prefix' => 'A', 'tasks' => [
                $task('A1', 'Log in using the administrator test account.', 'Participant reaches the administrator dashboard.', 'completed', 'no', ''),
                $task('A2', 'Create a new data steward account.', 'The account form is found and filled in without saving a real account.', 'completed', 'no', ''),
                $task('A3', 'Find the audit log and look for the last login of a user.', 'Participant opens the audit log and filters by user.', 'not_completed', 'yes', 'Could not find the audit log; it is under System, not Users.'),
            ]],
        ];
        $ratings = [4, 4, 5, 4, 4, 3, 4, 4];
        foreach ($d['statements'] as $i => $_) {
            $d['statements'][$i]['rating'] = $ratings[$i];
        }
        $d['comments'] = [
            'easiest' => 'Starting a training round and reading the performance report.',
            'difficult' => 'Finding the round log and the audit log; they are in places a new user would not look first.',
            'improve' => 'Add a link to the round log on the report page, and rename "System" to "Audit and system".',
            'other' => 'The messages after an action were clear.',
        ];
        $d['notes'] = 'Tested on a local copy with sample data (no real patient records) using Google Chrome. Two participants per role were planned; this sheet is for participant P-03.';
        $d['signoff'] = ['facilitator' => 'Demo Student', 'facilitator_date' => '2026-12-01', 'participant' => 'P-03', 'participant_date' => '2026-12-01'];

        return $d;
    }

    /** @return array<string, mixed> */
    private function research(string $system): array
    {
        $d = InstrumentTemplates::defaults('research', $system);
        $rate = function (array &$groups, array $ratings): void {
            $i = 0;
            foreach ($groups as &$g) {
                foreach ($g['statements'] as &$s) {
                    $s['rating'] = $ratings[$i++ % count($ratings)];
                }
            }
        };

        $d['e1'] = array_merge($d['e1'], ['respondent' => 'Dr. Lena Ortiz', 'role' => 'IT Expert', 'date' => '2026-12-01']);
        $rate($d['e1']['groups'], [5, 4, 4, 5, 3, 4, 4, 5, 4, 4, 3, 4]);
        $d['e2'] = array_merge($d['e2'], ['respondent' => 'Demo Student', 'role' => 'Researcher', 'date' => '2026-12-01', 'recorded_by' => 'Demo Student', 'verified_by' => '']);
        $d['e2']['tasks'] = [
            ['code' => 'T1', 'task' => 'Preparing a model performance report for one training round', 'manual' => ['t' => ['612', '598', '640'], 'errors' => '3', 'checked' => '12'], 'system' => ['t' => ['4.2', '4.1', '4.4'], 'errors' => '0', 'checked' => '12']],
            ['code' => 'T2', 'task' => 'Checking which clinic nodes took part in a round', 'manual' => ['t' => ['95', '88', '102'], 'errors' => '1', 'checked' => '9'], 'system' => ['t' => ['1.1', '0.9', '1.0'], 'errors' => '0', 'checked' => '9']],
            ['code' => 'T3', 'task' => 'Exporting the results of all rounds for the adviser', 'manual' => ['t' => ['310', '295', '321'], 'errors' => '2', 'checked' => '10'], 'system' => ['t' => ['6.0', '6.2', '5.9'], 'errors' => '1', 'checked' => '10']],
        ];
        $d['e3'] = array_merge($d['e3'], ['respondent' => 'Clinic IT in-charge', 'role' => 'Data Steward', 'date' => '2026-12-01', 'remarks' => 'Notifications were slow in the test (email step); everything else was clear.']);
        $rate($d['e3']['groups'], [4, 4, 5, 3, 4, 2, 4, 4]);
        $results = ['yes', 'yes', 'yes', 'yes', 'no', 'yes', 'yes', 'yes', 'yes'];
        $remarks = ['Login logged.', 'Failed login logged.', 'Dataset upload logged.', 'Edit logged.', 'Delete is not logged yet.', 'Round start logged.', 'Other node data not shown.', 'Redirected to the dashboard.', 'Redirected to login.'];
        foreach ($d['e4']['rows'] as $i => $_) {
            $d['e4']['rows'][$i]['result'] = $results[$i];
            $d['e4']['rows'][$i]['remarks'] = $remarks[$i];
            if ($d['e4']['rows'][$i]['by'] === '') {
                $d['e4']['rows'][$i]['by'] = $i < 6 ? 'Data Steward' : 'Clinician';
            }
        }
        $d['e4']['checked_by'] = 'Demo Student';

        return $d;
    }
}
