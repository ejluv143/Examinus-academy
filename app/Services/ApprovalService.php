<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Approval;
use App\Models\ApprovalSignature;
use App\Models\Defense;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Approval of a defense after its verdict: the signatures on the Research Approval Sheet (config/approval.php),
 * the signed scan the team uploads (D8 or D17), and the revisions cleared. The coordinator records each step.
 */
class ApprovalService
{
    public function __construct(private GradingService $grading) {}

    /** The signatories in order, with who they are and whether they have signed. @return list<array> */
    public function chain(Defense $defense): array
    {
        $defense->loadMissing(['team.project.staff.user', 'panel.user', 'signatures']);
        $adviser = $defense->team->project?->staff->firstWhere('type', 'adviser')?->user;
        $chair = $defense->panel->firstWhere('role', 'chair')?->user;
        $members = $defense->panel->where('role', 'member')->values();

        $signatories = collect(config('approval.signatories'))
            // A team without an adviser has nobody to sign as one, so that line is left out and does not hold the sheet up.
            ->reject(fn (array $s) => $s['source'] === 'adviser' && $adviser === null)
            ->values();

        // The sheet has two member lines; every further member the panel invited gets a line of their own after them.
        $lastMember = $signatories->filter(fn (array $s) => str_starts_with($s['source'], 'member:'))->keys()->last();
        if ($lastMember !== null) {
            $template = $signatories[$lastMember];
            $extra = $members->slice(2)->keys()->map(fn (int $i) => ['key' => 'panel_member_'.($i + 1), 'source' => 'member:'.$i] + $template);
            $signatories = $signatories->take($lastMember + 1)->concat($extra)->concat($signatories->slice($lastMember + 1))->values();
        }

        return $signatories->map(function (array $s) use ($defense, $adviser, $chair, $members) {
            $name = match (true) {
                $s['source'] === 'adviser' => $adviser?->name,
                $s['source'] === 'chair' => $chair?->name,
                str_starts_with($s['source'], 'member:') => $members[(int) substr($s['source'], 7)]?->user->name ?? null,
                default => null,
            };
            $signature = $defense->signatures->firstWhere('signatory', $s['key']);

            return $s + ['name' => $name, 'typed' => $s['source'] === 'typed', 'signature' => $signature];
        })->all();
    }

    /** Where the defense stands. @return array{eligible: bool, reason: ?string, signed: int, total: int, scan: ?DocumentVersion, scanCode: string, open: int, ready: bool, complete: bool, state: string} */
    public function state(Defense $defense): array
    {
        $defense->loadMissing(['grades', 'findings', 'approval']);
        $chain = $this->chain($defense);
        $verdicts = $defense->grades->pluck('verdict')->unique();
        $passing = config('approval.passing.'.$defense->kind, []);

        $reason = null;
        if ($defense->grades->isEmpty()) {
            $reason = 'The verdict has not been issued yet.';
        } elseif ($verdicts->contains(fn ($v) => ! in_array($v, $passing, true))) {
            $reason = 'The verdict does not lead to an approval sheet ('.$verdicts->diff($passing)->implode(', ').').';
        }

        $signed = collect($chain)->whereNotNull('signature')->count();
        $scanCode = config('approval.scan.'.$defense->kind);
        $scan = $defense->team->project?->documents()->where('deliverable', $scanCode)->first()?->versions()->first();
        $open = $defense->findings->where('status', 'open')->count();
        $complete = $defense->approval !== null;
        $ready = $reason === null && $signed === count($chain) && $scan !== null && $open === 0 && ! $complete;

        return [
            'eligible' => $reason === null, 'reason' => $reason, 'signed' => $signed, 'total' => count($chain), 'scan' => $scan, 'scanCode' => $scanCode,
            'open' => $open, 'ready' => $ready, 'complete' => $complete,
            'revisions' => $verdicts->contains('Approved with Revisions') || $defense->findings->isNotEmpty(),
            'state' => $complete ? 'Approved' : ($reason !== null ? 'Not eligible' : ($ready ? 'Ready to complete' : ($open > 0 ? 'Revisions open' : 'Awaiting signatures'))),
        ];
    }

    public function sign(Defense $defense, string $signatory, ?string $typedName, string|CarbonInterface $signedOn, User $actor): ApprovalSignature
    {
        return DB::transaction(function () use ($defense, $signatory, $typedName, $signedOn, $actor) {
            $defense = Defense::query()->lockForUpdate()->findOrFail($defense->id);
            $state = $this->state($defense);

            if (! $state['eligible']) {
                throw new RuleViolation($state['reason']);
            }
            if ($state['complete']) {
                throw new RuleViolation('The approval is complete, so signatures can no longer change.');
            }

            $entry = collect($this->chain($defense))->firstWhere('key', $signatory) ?? throw new RuleViolation('Unknown signatory.');
            $name = $entry['typed'] ? trim((string) $typedName) : $entry['name'];
            if (blank($name)) {
                throw new RuleViolation($entry['typed'] ? 'Enter the name of the '.$entry['label'].'.' : 'There is nobody to sign as '.$entry['label'].' yet.');
            }

            $date = Carbon::parse($signedOn)->startOfDay();
            if ($date->gt(now()) || $date->lt($defense->scheduled_at->copy()->startOfDay())) {
                throw new RuleViolation('The signing date must be between the day of the defense and today.');
            }

            $signature = ApprovalSignature::updateOrCreate(['defense_id' => $defense->id, 'signatory' => $signatory], ['signer_name' => $name, 'signed_on' => $date->toDateString(), 'recorded_by' => $actor->id]);
            Event::record('approval.signed', $defense, $actor, null, ['signatory' => $entry['label'], 'name' => $name, 'signed_on' => $date->toDateString()]);

            return $signature;
        });
    }

    public function unsign(Defense $defense, string $signatory, User $actor): void
    {
        DB::transaction(function () use ($defense, $signatory, $actor) {
            $defense = Defense::query()->lockForUpdate()->findOrFail($defense->id);

            if ($defense->approval()->exists()) {
                throw new RuleViolation('The approval is complete, so signatures can no longer change.');
            }

            $signature = $defense->signatures()->where('signatory', $signatory)->first();
            if ($signature) {
                $signature->delete();
                Event::record('approval.unsigned', $defense, $actor, ['signatory' => $signatory, 'name' => $signature->signer_name], null);
            }
        });
    }

    /** Close the approval once everything is in. It is final. */
    public function complete(Defense $defense, User $actor): Approval
    {
        return DB::transaction(function () use ($defense, $actor) {
            $defense = Defense::query()->lockForUpdate()->findOrFail($defense->id);
            $state = $this->state($defense);

            if ($state['complete']) {
                throw new RuleViolation('The approval is already complete.');
            }
            if (! $state['eligible']) {
                throw new RuleViolation($state['reason']);
            }
            if ($state['signed'] < $state['total']) {
                throw new RuleViolation('Not every signature is recorded yet ('.$state['signed'].' of '.$state['total'].').');
            }
            if ($state['scan'] === null) {
                throw new RuleViolation('The team has not uploaded the signed approval sheet ('.$state['scanCode'].') yet.');
            }
            if ($state['open'] > 0) {
                throw new RuleViolation($state['open'].' revision '.str('item')->plural($state['open']).' still need to be verified.');
            }

            $approval = Approval::create(['defense_id' => $defense->id, 'completed_at' => now(), 'completed_by' => $actor->id]);
            Event::record('approval.completed', $defense, $actor, null, ['kind' => $defense->kind, 'scan' => $state['scanCode']]);

            return $approval;
        });
    }
}
