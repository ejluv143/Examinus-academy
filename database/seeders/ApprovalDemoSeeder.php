<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Defense;
use App\Models\Document;
use App\Models\ProjectStaff;
use App\Models\Term;
use App\Models\User;
use App\Services\GradingService;
use App\Services\PanelService;
use App\Services\ProjectService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Local only: gives the demo team (the one Demo Student leads) a finished final defense with the verdict issued
 * and the signed scan uploaded, so it shows on the Approvals page ready to complete.
 * Run with: php artisan db:seed --class=ApprovalDemoSeeder
 */
class ApprovalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('The demo approval is for local and testing only; nothing was created.');

            return;
        }

        $student = User::where('email', 'student@example.test')->first();
        $team = $student && ($term = Term::current()) ? $student->currentTeam($term) : null;
        $coordinator = User::where('email', 'dev@example.test')->first();
        if (! $team || ! $coordinator) {
            $this->command?->warn('Run the main seeder first (Demo Student needs a team).');

            return;
        }
        if (Defense::where('team_id', $team->id)->where('kind', 'final')->whereHas('grades')->exists()) {
            $this->command?->info('Team '.$team->alias.' already has a finished final defense.');

            return;
        }

        $project = app(ProjectService::class)->forTeam($team);
        $adviser = User::where('email', 'faculty1@example.test')->firstOrFail();
        ProjectStaff::firstOrCreate(['project_id' => $project->id, 'user_id' => $adviser->id, 'type' => 'adviser']);

        $panel = [
            [User::where('email', 'faculty2@example.test')->firstOrFail(), 'chair'],
            [User::where('email', 'faculty3@example.test')->firstOrFail(), 'member'],
            [User::firstOrCreate(['email' => 'panel3@example.test'], ['name' => 'Prof. Elena Reyes', 'password' => env('DEV_ACCOUNT_PASSWORD', 'password'), 'role' => UserRole::Faculty, 'email_verified_at' => now()]), 'member'],
        ];

        $defense = Defense::create(['team_id' => $team->id, 'kind' => 'final', 'scheduled_at' => now()->subDays(3), 'venue' => 'Room 301, IT Building']);
        $panelService = app(PanelService::class);
        foreach ($panel as [$user, $role]) {
            $panelService->assign($defense, $user, $role, $coordinator);
        }

        $grading = app(GradingService::class);
        $ids = $team->activeMembers()->pluck('id');
        foreach ($panel as [$user]) {
            $grading->save($defense, $user, [
                'output' => 55,
                'oral' => $ids->mapWithKeys(fn ($id) => [$id => 10])->all(),
                'skills' => $ids->mapWithKeys(fn ($id) => [$id => 10])->all(),
            ]);
        }
        $grading->issue($defense, $panel[0][0]);

        // The signed approval sheet the team uploads (D17), so the approval is ready to complete.
        $path = 'demo/approval-sheet-signed.pdf';
        $body = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 612 792]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
        Storage::disk('local')->put($path, $body);
        $document = Document::firstOrCreate(['project_id' => $project->id, 'deliverable' => 'D17'], ['status' => 'approved']);
        $document->versions()->create([
            'number' => 1, 'path' => $path, 'original_name' => 'approval-sheet-signed.pdf', 'mime' => 'application/pdf',
            'size' => strlen($body), 'sha256' => hash('sha256', $body), 'uploaded_by' => $student->id, 'source' => 'upload',
        ]);

        $this->command?->info('Created a finished final defense with its signed scan for Team '.$team->alias.'. Open /approvals as dev@example.test.');
    }
}
