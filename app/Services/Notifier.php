<?php

namespace App\Services;

use App\Enums\Permission;
use App\Models\Consultation;
use App\Models\Defense;
use App\Models\Document;
use App\Models\Event;
use App\Models\Instrument;
use App\Models\Journal;
use App\Models\PanelMember;
use App\Models\Project;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Turns what happens in the app (the audit events) into notifications for the people it concerns.
 * It never notifies the person who did the thing, and a failure here never breaks the action itself.
 */
class Notifier
{
    public function fromEvent(Event $event): void
    {
        try {
            $this->dispatch($event);
        } catch (Throwable $e) {
            Log::warning('Notification skipped for '.$event->type.': '.$e->getMessage());
        }
    }

    private function dispatch(Event $e): void
    {
        $subject = $e->subject;
        $actor = $e->actor_id ? User::find($e->actor_id) : null;
        $who = $actor?->name ?? 'Someone';
        $after = $e->after ?? [];

        match ($e->type) {
            'instrument.shared' => $this->instrument($subject, fn (Instrument $i, Project $p, Team $t) => $this->tell($this->advisers($p), $actor, 'New form from Team '.$t->alias, $who.' shared the '.$i->typeLabel().' with you.', route('instrument-reviews.show', $i), 'fact_check', 'document')),
            'instrument.approved' => $this->instrument($subject, fn (Instrument $i, Project $p, Team $t) => $this->tell($this->members($t), $actor, 'Form approved', $who.' approved your '.$i->typeLabel().' with a score of '.($after['total'] ?? '').'.', route('student.instruments.index'), 'verified', 'document')),
            'instrument.returned' => $this->instrument($subject, fn (Instrument $i, Project $p, Team $t) => $this->tell($this->members($t), $actor, 'Form returned for revision', $who.' returned your '.$i->typeLabel().'. Read the remarks, fix it and share it again.', route('student.instruments.index'), 'rate_review', 'document')),
            'project.submitted' => $this->project($subject, fn (Project $p, Team $t) => $this->tell($this->advisers($p), $actor, 'Proposal submitted', 'Team '.$t->alias.' is waiting for your decision.', route('projects.show', $t), 'rule', 'proposal')),
            'project.approved' => $this->project($subject, fn (Project $p, Team $t) => $this->tell($this->members($t), $actor, 'Your proposal was approved', $who.' approved your proposal'.(! empty($after['note']) ? ': '.str($after['note'])->limit(80) : '.'), route('student.project.show'), 'task_alt', 'proposal')),
            'project.revision_requested' => $this->project($subject, fn (Project $p, Team $t) => $this->tell($this->members($t), $actor, 'Your adviser asked for changes', $who.' sent your proposal back'.(! empty($after['note']) ? ': '.str($after['note'])->limit(80) : '.'), route('student.project.show'), 'rate_review', 'proposal')),
            'project.adviser_chosen' => $this->project($subject, function (Project $p, Team $t) use ($actor, $after) {
                $chosen = ! empty($after['adviser_id']) ? User::find($after['adviser_id']) : null;
                if ($chosen) {
                    $this->tell(collect([$chosen]), $actor, 'You are now an adviser', 'You were assigned to Team '.$t->alias.'.', route('projects.show', $t), 'supervisor_account', 'team');
                    $this->tell($this->members($t), $actor, 'Your adviser was set', $chosen->name.' is now the adviser of Team '.$t->alias.'.', route('student.project.show'), 'supervisor_account', 'team');
                }
            }),
            'document.uploaded', 'document.written' => $this->document($subject, fn (Project $p, Team $t) => $this->tell($this->advisers($p), $actor, 'New file from Team '.$t->alias, ($after['deliverable'] ?? 'A deliverable').(isset($after['version']) ? ', version '.$after['version'] : '').' was sent in.', route('reviews.index'), 'upload_file', 'file')),
            'announcement.posted' => $this->tell($subject->recipients(), $actor, $subject->title, Str::limit(preg_replace('/\s+/', ' ', $subject->body), 140), route('notices.index'), 'campaign', 'general'),
            'document.file_missing' => $this->document($subject, fn (Project $p, Team $t) => $this->tell($this->members($t), $actor, 'Please upload a file again', ($after['deliverable'] ?? 'A deliverable').' ('.($after['file'] ?? 'your file').') is no longer on the server. Open Submissions and upload it again.', route('student.submissions.index'), 'upload_file', 'team')),
            'document.approved' => $this->document($subject, function (Project $p, Team $t) use ($actor, $after, $who) {
                $final = in_array($after['deliverable'] ?? '', ['D15', 'D16'], true);
                $this->tell($this->members($t), $actor, $final ? 'Ready for your final defense' : 'Deliverable approved', $final ? $who.' approved your final manuscript. The coordinator can now schedule your final defense.' : $who.' approved '.($after['deliverable'] ?? 'your deliverable').'.', route('student.submissions.index'), 'task_alt', 'file');
                if ($final) {
                    $coordinators = User::query()->get()->filter(fn (User $u) => $u->hasPermission(Permission::PanelsManage));
                    $this->tell($coordinators, $actor, 'Ready for a defense schedule', 'Team '.$t->alias.' has an approved final manuscript. Set a date and a panel.', route('schedule.index'), 'event_available', 'team');
                }
            }),
            'document.revision_requested' => $this->document($subject, fn (Project $p, Team $t) => $this->tell($this->members($t), $actor, 'Changes requested', $who.' asked for changes to '.($after['deliverable'] ?? 'a deliverable').'.', route('student.submissions.index'), 'rate_review', 'file')),
            'comment.added', 'comment.replied' => $this->document($subject, function (Project $p, Team $t) use ($actor, $after, $who, $e) {
                $fromTeam = $actor && $t->hasMember($actor);
                $what = ($e->type === 'comment.added' ? 'commented on ' : 'replied about ').($after['deliverable'] ?? 'a file').'.';
                if ($fromTeam) {
                    $this->tell($this->advisers($p), $actor, 'Team '.$t->alias.' replied', $who.' '.$what, route('reviews.index'), 'forum', 'comment');
                } else {
                    $this->tell($this->members($t), $actor, 'New review comment', $who.' '.$what, route('student.submissions.index'), 'forum', 'comment');
                }
            }),
            'defense.scheduled', 'defense.updated' => $this->defense($subject, function (Defense $d, Team $t) use ($actor, $e) {
                $when = $d->scheduled_at->format('D, M j · g:i A');
                $title = $e->type === 'defense.scheduled' ? 'Defense scheduled' : 'Defense changed';
                $this->tell($this->members($t), $actor, $title, 'Team '.$t->alias.': '.$when.($d->venue ? ' at '.$d->venue : '').'.', route('student.dashboard'), 'event', 'defense');
                $this->tell($this->advisers($t->project)->merge($this->panelists($d)), $actor, $title, 'Team '.$t->alias.': '.$when.($d->venue ? ' at '.$d->venue : '').'.', route('schedule.index'), 'event', 'defense');
            }),
            'panel.assigned' => $this->defense($subject, function (Defense $d, Team $t) use ($actor, $after) {
                $user = ! empty($after['user_id']) ? User::find($after['user_id']) : null;
                if ($user) {
                    $this->tell(collect([$user]), $actor, 'You were added to a panel', 'Team '.$t->alias.', '.$d->scheduled_at->format('M j, g:i A').' · '.(PanelMember::ROLES[$after['role'] ?? 'member'] ?? 'panelist').'.', route('evaluations.show', $d), 'gavel', 'defense');
                }
            }),
            'panel.removed' => $this->defense($subject, function (Defense $d, Team $t) use ($actor, $e) {
                $user = ! empty($e->before['user_id']) ? User::find($e->before['user_id']) : null;
                if ($user) {
                    $this->tell(collect([$user]), $actor, 'You were removed from a panel', 'Team '.$t->alias.', '.$d->scheduled_at->format('M j, g:i A').'.', route('schedule.index'), 'gavel', 'defense');
                }
            }),
            'consultation.started' => $this->project($subject, fn (Project $p, Team $t) => $this->tell($this->advisers($p), $actor, 'Consultation started', 'Team '.$t->alias.' started a consultation with you.', route('consultations.index', ['team' => $t->id]), 'event_available', 'consultation')),
            'consultation.ended' => $this->project($subject, fn (Project $p, Team $t) => $this->tell($this->advisers($p), $actor, 'Consultation finished', 'Team '.$t->alias.': '.Consultation::formatMinutes($after['minutes'] ?? null).', '.($after['present'] ?? 0).' present.', route('consultations.index', ['team' => $t->id]), 'event_available', 'consultation')),
            'consultation.logged' => $this->project($subject, fn (Project $p, Team $t) => $this->tell($this->members($t), $actor, 'Consultation logged', $who.' logged a consultation with your team.', route('student.consultations.index'), 'event_available', 'consultation')),
            'journal.acknowledged' => $this->journal($subject, fn (User $author) => $this->tell(collect([$author]), $actor, 'Your journal was read', $who.' acknowledged your entry for the week of '.($after['week_of'] ?? 'this week').'.', route('student.journal.index'), 'edit_note', 'journal')),
            'evaluation.issued' => $this->defense($subject, function (Defense $d, Team $t) use ($actor) {
                $this->tell($this->members($t), $actor, 'Your defense result is out', 'The panel issued the verdict for Team '.$t->alias.'.', route('student.dashboard'), 'workspace_premium', 'defense');
                $this->tell($this->advisers($t->project), $actor, 'Verdict issued', 'The panel issued the verdict for Team '.$t->alias.'.', route('evaluations.show', $d), 'workspace_premium', 'defense');
            }),
            'approval.completed' => $this->defense($subject, fn (Defense $d, Team $t) => $this->tell($this->members($t), $actor, 'Approval sheet complete', 'The approval sheet for Team '.$t->alias.' is complete.', route('student.dashboard'), 'verified', 'defense')),
            'team.joined' => $subject instanceof Team ? $this->tell($this->members($subject), $actor, 'New teammate', $who.' joined Team '.$subject->alias.'.', route('student.team.show'), 'group_add', 'team') : null,
            default => null,
        };
    }

    private function project($subject, callable $then): void
    {
        if ($subject instanceof Project && $subject->team) {
            $then($subject, $subject->team);
        }
    }

    private function instrument($subject, callable $then): void
    {
        if ($subject instanceof Instrument && $subject->team?->project) {
            $then($subject, $subject->team->project, $subject->team);
        }
    }

    private function document($subject, callable $then): void
    {
        if ($subject instanceof Document && $subject->project?->team) {
            $then($subject->project, $subject->project->team);
        }
    }

    private function defense($subject, callable $then): void
    {
        if ($subject instanceof Defense && $subject->team) {
            $then($subject, $subject->team);
        }
    }

    private function journal($subject, callable $then): void
    {
        $author = $subject instanceof Journal ? TeamMember::with('user')->find($subject->team_member_id)?->user : null;
        if ($author) {
            $then($author);
        }
    }

    /** @return Collection<int, User> */
    private function members(Team $team): Collection
    {
        return $team->activeMembers()->with('user')->get()->pluck('user')->filter()->values();
    }

    /** @return Collection<int, User> */
    private function advisers(?Project $project): Collection
    {
        return $project ? $project->staff()->where('type', 'adviser')->with('user')->get()->pluck('user')->filter()->values() : collect();
    }

    /** @return Collection<int, User> */
    private function panelists(Defense $defense): Collection
    {
        return $defense->panel()->with('user')->get()->pluck('user')->filter()->values();
    }

    /** Send to each person once, never to the person who caused it. */
    private function tell(Collection $users, ?User $actor, string $title, string $body, string $url, string $icon, string $kind): void
    {
        foreach ($users->unique('id') as $user) {
            if ($actor && $user->is($actor)) {
                continue;
            }
            $user->notify(new AppNotification($title, $body, $url, $icon, $kind));
        }
    }
}
