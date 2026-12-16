<?php

namespace App\Console\Commands;

use App\Models\CitationCheck;
use App\Models\CompassSavedPaper;
use App\Models\User;
use App\Services\ReferenceWatchService;
use Illuminate\Console\Command;

class RunReferenceWatch extends Command
{
    protected $signature = 'reference-watch:run';

    protected $description = 'Re-check the sources students keep for retractions and corrections (run weekly).';

    public function handle(ReferenceWatchService $watch): int
    {
        $ids = CompassSavedPaper::query()->pluck('user_id')->merge(CitationCheck::query()->pluck('user_id'))->unique();
        $alerts = 0;
        foreach (User::whereIn('id', $ids)->get() as $user) {
            $alerts += $watch->run($user)?->count() ?? 0;
        }
        $this->info("Checked {$ids->count()} students, {$alerts} new alerts.");

        return self::SUCCESS;
    }
}
