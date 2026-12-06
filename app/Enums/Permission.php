<?php

namespace App\Enums;

/**
 * What staff can open or do. Each role starts from the defaults below, and a super admin can
 * change them per role on the Permissions page (stored as overrides, see App\Services\Permissions).
 * Students are not covered: the student area is fixed. Whatever belongs to being a team's own
 * adviser or panelist (approving, scoring) stays tied to that assignment, not to a permission.
 */
enum Permission: string
{
    case ProjectsView = 'projects.view';
    case ReviewsView = 'reviews.view';
    case DiagramsView = 'diagrams.view';
    case ScheduleView = 'schedule.view';
    case EvaluationsView = 'evaluations.view';
    case TeamsViewAll = 'teams.view_all';
    case AdvisersAssign = 'advisers.assign';
    case PanelsManage = 'panels.manage';
    case CriteriaManage = 'criteria.manage';
    case ApprovalsManage = 'approvals.manage';
    case ReportsView = 'reports.view';
    case AnnouncementsManage = 'announcements.manage';

    public function label(): string
    {
        return match ($this) {
            self::ProjectsView => 'Projects',
            self::ReviewsView => 'Document Reviews',
            self::DiagramsView => 'Diagrams',
            self::ScheduleView => 'Defense Schedules',
            self::EvaluationsView => 'Evaluations',
            self::TeamsViewAll => 'See every team',
            self::AdvisersAssign => 'Assign advisers',
            self::PanelsManage => 'Manage panels and defenses',
            self::CriteriaManage => 'Edit evaluation criteria',
            self::ApprovalsManage => 'Manage approval sheets',
            self::ReportsView => 'Reports',
            self::AnnouncementsManage => 'Announcements',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ProjectsView => 'Open the project registry and project pages.',
            self::ReviewsView => 'Open the document review screen.',
            self::DiagramsView => 'Open the diagram browser.',
            self::ScheduleView => 'Open the defense schedule.',
            self::EvaluationsView => 'Open evaluations the person is allowed to see.',
            self::TeamsViewAll => 'Without it, only teams they advise or sit on the panel of.',
            self::AdvisersAssign => 'Pick or change the adviser of a team.',
            self::PanelsManage => 'Schedule defenses and assign panelists.',
            self::CriteriaManage => 'Add, change, reorder and remove rubric criteria.',
            self::ApprovalsManage => 'Record signatures and complete approval sheets.',
            self::ReportsView => 'Open and export reports.',
            self::AnnouncementsManage => 'Post, edit and delete announcements for students and faculty.',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::ProjectsView, self::ReviewsView, self::DiagramsView, self::ScheduleView, self::EvaluationsView => 'Screens',
            self::TeamsViewAll => 'Reach',
            default => 'Management',
        };
    }

    /** Roles whose permissions a super admin can edit. */
    public static function editableRoles(): array
    {
        return [UserRole::Faculty, UserRole::Coordinator, UserRole::Admin];
    }

    /** What a role may do before any override. */
    public static function defaultsFor(UserRole $role): array
    {
        return match ($role) {
            UserRole::Faculty => [self::ProjectsView, self::ReviewsView, self::DiagramsView, self::ScheduleView, self::EvaluationsView],
            UserRole::Coordinator, UserRole::Admin => self::cases(),
            UserRole::SuperAdmin => [self::ReportsView],   // runs the system, not the capstone work; fixed
            UserRole::Student => [],
        };
    }
}
