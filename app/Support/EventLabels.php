<?php

namespace App\Support;

use App\Enums\Deliverable;
use App\Models\Event;

/** Plain-words versions of audit events, for activity lists. */
class EventLabels
{
    private const LABELS = [
        'team.created' => 'created the team', 'team.joined' => 'joined the team', 'team.left' => 'left the team',
        'team.disbanded' => 'disbanded the team', 'team.moved' => 'moved the team to another term', 'team.role_changed' => 'changed role',
        'project.saved' => 'saved the proposal draft', 'project.adviser_chosen' => 'changed the adviser',
        'project.submitted' => 'submitted the proposal', 'instrument.created' => 'started a test or research form', 'instrument.uploaded' => 'uploaded a test or research form', 'instrument.shared' => 'shared a test or research form', 'instrument.approved' => 'approved a test or research form', 'instrument.returned' => 'returned a test or research form for revision', 'document.uploaded' => 'uploaded a file', 'project.approved' => 'approved the proposal', 'project.revision_requested' => 'asked for revisions',
        'consultation.logged' => 'logged a consultation', 'consultation.started' => 'started a consultation', 'consultation.ended' => 'ended a consultation', 'consultation.cancelled' => 'cancelled a consultation', 'journal.acknowledged' => 'acknowledged a journal entry',
        'defense.scheduled' => 'scheduled a defense', 'defense.updated' => 'changed a defense date or venue', 'panel.assigned' => 'added a panelist', 'panel.removed' => 'removed a panelist',
        'evaluation.scored' => 'saved evaluation scores', 'evaluation.issued' => 'issued the verdict', 'peer.evaluated' => 'answered the peer evaluation',
        'criteria.added' => 'added an evaluation criterion', 'criteria.updated' => 'changed an evaluation criterion', 'criteria.removed' => 'removed an evaluation criterion',
        'finding.added' => 'recorded a finding', 'finding.verified' => 'verified a finding',
        'approval.signed' => 'recorded a signature', 'approval.unsigned' => 'removed a recorded signature', 'approval.completed' => 'completed the approval sheet',
        'comment.added' => 'commented on a file', 'comment.replied' => 'replied to a comment',
        'comment.resolved' => 'resolved a comment', 'comment.reopened' => 'reopened a comment',
        'rubric.toggled' => 'switched a project rubric on or off', 'term.created' => 'added a term', 'term.made_current' => 'made a term the current one',
        'permissions.updated' => 'changed role permissions', 'permissions.reset' => 'reset role permissions to the defaults',
        'announcement.posted' => 'posted an announcement', 'announcement.updated' => 'edited an announcement', 'announcement.deleted' => 'deleted an announcement', 'user.verification_resent' => 'sent the email confirmation link again', 'user.impersonation_started' => 'started viewing the app as this person', 'user.impersonation_stopped' => 'stopped viewing the app as this person',
        'document.revision_requested' => 'asked for a revision', 'document.approved' => 'approved a file', 'document.version_deleted' => 'removed an uploaded version', 'document.written' => 'wrote a document',
        'system.storage_checked' => 'ran the storage test', 'document.file_missing' => 'told a team to upload a missing file again',
        'user.created' => 'created an account', 'user.role_changed' => 'changed an account role', 'user.deactivated' => 'deactivated an account',
        'user.reactivated' => 'reactivated an account', 'user.password_reset' => 'reset an account password',
    ];

    public static function for(Event $event): string
    {
        $text = self::LABELS[$event->type] ?? $event->type;

        if ($event->type === 'document.uploaded' && isset($event->after['deliverable'])) {
            $title = Deliverable::tryFrom($event->after['deliverable'])?->title();
            $text .= $title ? ': '.$title.' (version '.$event->after['version'].')' : ' (version '.$event->after['version'].')';
        }

        return $text;
    }
}
