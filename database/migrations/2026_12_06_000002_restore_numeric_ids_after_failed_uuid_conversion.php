<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Repairs a database that the UUID conversion (2026_12_06_000001_convert_ids_to_uuids) left half done.
 *
 * That conversion could not finish on TiDB, which refuses to drop a numeric primary key. It had already swapped
 * every link column (events.actor_id, panel_members.user_id, ...) to the parent's UUID, dropped the foreign keys
 * and indexes, and given every table a `uuid_new` column, but the tables' own ids were still numbers. Nothing was
 * deleted: each table still has its numeric id and the matching `uuid_new`. This puts the numeric links back by
 * joining on `uuid_new`, drops `uuid_new`, and recreates the indexes and foreign keys the conversion removed.
 *
 * It does nothing on a healthy database (no `users.uuid_new`), and it refuses to guess if a table was already
 * converted. It can be run again after an interruption.
 */
return new class extends Migration
{
    private const NONE = '00000000-0000-0000-0000-000000000000';

    /** Tables that had a numeric id when the conversion started. */
    private const TABLES = ['approval_signatures', 'approvals', 'comments', 'consultation_attendances', 'consultations', 'conversations', 'defenses', 'diagrams', 'document_versions', 'documents', 'evaluation_scores', 'events', 'findings', 'grades', 'instrument_reviews', 'instruments', 'journals', 'mcp_tokens', 'messages', 'panel_members', 'peer_evaluations', 'permission_overrides', 'project_staff', 'projects', 'rubric_criteria', 'student_documents', 'team_members', 'teams', 'terms', 'user_ai_settings', 'users'];

    /**
     * Every column that points at one of those ids. `parent` is '*' for the audit log's subject, which points at
     * whichever model its type names. `default` is '0' where "none" used to be stored as 0.
     */
    private const LINKS = [
        ['table' => 'approval_signatures', 'col' => 'defense_id', 'parent' => 'defenses', 'fk' => 'approval_signatures_defense_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'approval_signatures', 'col' => 'recorded_by', 'parent' => 'users', 'fk' => 'approval_signatures_recorded_by_foreign', 'rule' => 'NO ACTION', 'null' => false, 'default' => null],
        ['table' => 'approvals', 'col' => 'completed_by', 'parent' => 'users', 'fk' => 'approvals_completed_by_foreign', 'rule' => 'NO ACTION', 'null' => false, 'default' => null],
        ['table' => 'approvals', 'col' => 'defense_id', 'parent' => 'defenses', 'fk' => 'approvals_defense_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'comments', 'col' => 'author_id', 'parent' => 'users', 'fk' => 'comments_author_id_foreign', 'rule' => 'NO ACTION', 'null' => false, 'default' => null],
        ['table' => 'comments', 'col' => 'document_version_id', 'parent' => 'document_versions', 'fk' => 'comments_document_version_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'comments', 'col' => 'parent_id', 'parent' => 'comments', 'fk' => 'comments_parent_id_foreign', 'rule' => 'CASCADE', 'null' => true, 'default' => null],
        ['table' => 'comments', 'col' => 'resolved_by', 'parent' => 'users', 'fk' => 'comments_resolved_by_foreign', 'rule' => 'NO ACTION', 'null' => true, 'default' => null],
        ['table' => 'consultation_attendances', 'col' => 'consultation_id', 'parent' => 'consultations', 'fk' => 'consultation_attendances_consultation_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'consultation_attendances', 'col' => 'marked_by', 'parent' => 'users', 'fk' => 'consultation_attendances_marked_by_foreign', 'rule' => 'SET NULL', 'null' => true, 'default' => null],
        ['table' => 'consultation_attendances', 'col' => 'team_member_id', 'parent' => 'team_members', 'fk' => 'consultation_attendances_team_member_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'consultations', 'col' => 'adviser_id', 'parent' => 'users', 'fk' => 'consultations_adviser_id_foreign', 'rule' => 'NO ACTION', 'null' => false, 'default' => null],
        ['table' => 'consultations', 'col' => 'project_id', 'parent' => 'projects', 'fk' => 'consultations_project_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'consultations', 'col' => 'started_by', 'parent' => 'users', 'fk' => 'consultations_started_by_foreign', 'rule' => 'SET NULL', 'null' => true, 'default' => null],
        ['table' => 'conversation_reads', 'col' => 'conversation_id', 'parent' => 'conversations', 'fk' => 'conversation_reads_conversation_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'conversation_reads', 'col' => 'user_id', 'parent' => 'users', 'fk' => 'conversation_reads_user_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'conversations', 'col' => 'team_id', 'parent' => 'teams', 'fk' => 'conversations_team_id_foreign', 'rule' => 'CASCADE', 'null' => true, 'default' => null],
        ['table' => 'conversations', 'col' => 'user_high_id', 'parent' => 'users', 'fk' => 'conversations_user_high_id_foreign', 'rule' => 'CASCADE', 'null' => true, 'default' => null],
        ['table' => 'conversations', 'col' => 'user_low_id', 'parent' => 'users', 'fk' => 'conversations_user_low_id_foreign', 'rule' => 'CASCADE', 'null' => true, 'default' => null],
        ['table' => 'defenses', 'col' => 'team_id', 'parent' => 'teams', 'fk' => 'defenses_team_id_foreign', 'rule' => 'CASCADE', 'null' => true, 'default' => null],
        ['table' => 'defenses', 'col' => 'term_id', 'parent' => 'terms', 'fk' => 'defenses_term_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'diagrams', 'col' => 'created_by', 'parent' => 'users', 'fk' => 'diagrams_created_by_foreign', 'rule' => 'NO ACTION', 'null' => false, 'default' => null],
        ['table' => 'diagrams', 'col' => 'team_id', 'parent' => 'teams', 'fk' => 'diagrams_team_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'diagrams', 'col' => 'updated_by', 'parent' => 'users', 'fk' => 'diagrams_updated_by_foreign', 'rule' => 'NO ACTION', 'null' => false, 'default' => null],
        ['table' => 'document_versions', 'col' => 'document_id', 'parent' => 'documents', 'fk' => 'document_versions_document_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'document_versions', 'col' => 'uploaded_by', 'parent' => 'users', 'fk' => 'document_versions_uploaded_by_foreign', 'rule' => 'NO ACTION', 'null' => false, 'default' => null],
        ['table' => 'documents', 'col' => 'project_id', 'parent' => 'projects', 'fk' => 'documents_project_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'documents', 'col' => 'reviewed_by', 'parent' => 'users', 'fk' => 'documents_reviewed_by_foreign', 'rule' => 'SET NULL', 'null' => true, 'default' => null],
        ['table' => 'evaluation_scores', 'col' => 'defense_id', 'parent' => 'defenses', 'fk' => 'evaluation_scores_defense_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'evaluation_scores', 'col' => 'scorer_id', 'parent' => 'users', 'fk' => 'evaluation_scores_scorer_id_foreign', 'rule' => 'NO ACTION', 'null' => false, 'default' => null],
        ['table' => 'events', 'col' => 'actor_id', 'parent' => 'users', 'fk' => 'events_actor_id_foreign', 'rule' => 'SET NULL', 'null' => true, 'default' => null],
        ['table' => 'findings', 'col' => 'defense_id', 'parent' => 'defenses', 'fk' => 'findings_defense_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'findings', 'col' => 'raised_by', 'parent' => 'users', 'fk' => 'findings_raised_by_foreign', 'rule' => 'NO ACTION', 'null' => false, 'default' => null],
        ['table' => 'findings', 'col' => 'verified_by', 'parent' => 'users', 'fk' => 'findings_verified_by_foreign', 'rule' => 'NO ACTION', 'null' => true, 'default' => null],
        ['table' => 'grades', 'col' => 'defense_id', 'parent' => 'defenses', 'fk' => 'grades_defense_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'grades', 'col' => 'issued_by', 'parent' => 'users', 'fk' => 'grades_issued_by_foreign', 'rule' => 'NO ACTION', 'null' => false, 'default' => null],
        ['table' => 'grades', 'col' => 'team_member_id', 'parent' => 'team_members', 'fk' => 'grades_team_member_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'instrument_reviews', 'col' => 'instrument_id', 'parent' => 'instruments', 'fk' => 'instrument_reviews_instrument_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'instrument_reviews', 'col' => 'reviewer_id', 'parent' => 'users', 'fk' => 'instrument_reviews_reviewer_id_foreign', 'rule' => 'NO ACTION', 'null' => false, 'default' => null],
        ['table' => 'instruments', 'col' => 'created_by', 'parent' => 'users', 'fk' => 'instruments_created_by_foreign', 'rule' => 'NO ACTION', 'null' => false, 'default' => null],
        ['table' => 'instruments', 'col' => 'team_id', 'parent' => 'teams', 'fk' => 'instruments_team_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'instruments', 'col' => 'updated_by', 'parent' => 'users', 'fk' => 'instruments_updated_by_foreign', 'rule' => 'SET NULL', 'null' => true, 'default' => null],
        ['table' => 'journals', 'col' => 'team_member_id', 'parent' => 'team_members', 'fk' => 'journals_team_member_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'mcp_tokens', 'col' => 'user_id', 'parent' => 'users', 'fk' => 'mcp_tokens_user_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'messages', 'col' => 'conversation_id', 'parent' => 'conversations', 'fk' => 'messages_conversation_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'messages', 'col' => 'user_id', 'parent' => 'users', 'fk' => 'messages_user_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'panel_members', 'col' => 'defense_id', 'parent' => 'defenses', 'fk' => 'panel_members_defense_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'panel_members', 'col' => 'user_id', 'parent' => 'users', 'fk' => 'panel_members_user_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'peer_evaluations', 'col' => 'evaluator_id', 'parent' => 'team_members', 'fk' => 'peer_evaluations_evaluator_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'peer_evaluations', 'col' => 'subject_id', 'parent' => 'team_members', 'fk' => 'peer_evaluations_subject_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'project_staff', 'col' => 'project_id', 'parent' => 'projects', 'fk' => 'project_staff_project_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'project_staff', 'col' => 'user_id', 'parent' => 'users', 'fk' => 'project_staff_user_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'projects', 'col' => 'team_id', 'parent' => 'teams', 'fk' => 'projects_team_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'projects', 'col' => 'term_id', 'parent' => 'terms', 'fk' => 'projects_term_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'student_documents', 'col' => 'user_id', 'parent' => 'users', 'fk' => 'student_documents_user_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'team_members', 'col' => 'team_id', 'parent' => 'teams', 'fk' => 'team_members_team_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'team_members', 'col' => 'user_id', 'parent' => 'users', 'fk' => 'team_members_user_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'teams', 'col' => 'created_by', 'parent' => 'users', 'fk' => 'teams_created_by_foreign', 'rule' => 'NO ACTION', 'null' => false, 'default' => null],
        ['table' => 'teams', 'col' => 'term_id', 'parent' => 'terms', 'fk' => 'teams_term_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'user_ai_settings', 'col' => 'user_id', 'parent' => 'users', 'fk' => 'user_ai_settings_user_id_foreign', 'rule' => 'CASCADE', 'null' => false, 'default' => null],
        ['table' => 'conversation_reads', 'col' => 'last_read_message_id', 'parent' => 'messages', 'fk' => null, 'rule' => null, 'null' => false, 'default' => '0'],
        ['table' => 'evaluation_scores', 'col' => 'team_member_id', 'parent' => 'team_members', 'fk' => null, 'rule' => null, 'null' => false, 'default' => '0'],
        ['table' => 'events', 'col' => 'subject_id', 'parent' => '*', 'fk' => null, 'rule' => null, 'null' => false, 'default' => null],
        ['table' => 'notifications', 'col' => 'notifiable_id', 'parent' => 'users', 'fk' => null, 'rule' => null, 'null' => false, 'default' => null],
        ['table' => 'sessions', 'col' => 'user_id', 'parent' => 'users', 'fk' => null, 'rule' => null, 'null' => true, 'default' => null],
    ];

    /** The audit log's subject types and the tables they live in. */
    private const MORPH = [
        'App\\Models\\Approval' => 'approvals',
        'App\\Models\\ApprovalSignature' => 'approval_signatures',
        'App\\Models\\Comment' => 'comments',
        'App\\Models\\Consultation' => 'consultations',
        'App\\Models\\ConsultationAttendance' => 'consultation_attendances',
        'App\\Models\\Conversation' => 'conversations',
        'App\\Models\\Defense' => 'defenses',
        'App\\Models\\Diagram' => 'diagrams',
        'App\\Models\\Document' => 'documents',
        'App\\Models\\DocumentVersion' => 'document_versions',
        'App\\Models\\EvaluationScore' => 'evaluation_scores',
        'App\\Models\\Event' => 'events',
        'App\\Models\\Finding' => 'findings',
        'App\\Models\\Grade' => 'grades',
        'App\\Models\\Instrument' => 'instruments',
        'App\\Models\\InstrumentReview' => 'instrument_reviews',
        'App\\Models\\Journal' => 'journals',
        'App\\Models\\McpToken' => 'mcp_tokens',
        'App\\Models\\Message' => 'messages',
        'App\\Models\\PanelMember' => 'panel_members',
        'App\\Models\\PeerEvaluation' => 'peer_evaluations',
        'App\\Models\\Project' => 'projects',
        'App\\Models\\ProjectStaff' => 'project_staff',
        'App\\Models\\RubricCriterion' => 'rubric_criteria',
        'App\\Models\\StudentDocument' => 'student_documents',
        'App\\Models\\Team' => 'teams',
        'App\\Models\\TeamMember' => 'team_members',
        'App\\Models\\Term' => 'terms',
        'App\\Models\\User' => 'users',
        'App\\Models\\UserAiSetting' => 'user_ai_settings',
    ];

    /** Tables whose primary key is made of link columns, and so was lost when those columns were swapped. */
    private const COMPOSITE_KEYS = ['conversation_reads' => ['conversation_id', 'user_id']];

    /** The ordinary indexes the conversion dropped. */
    private const INDEXES = [
        [
            'table' => 'approval_signatures',
            'name' => 'approval_signatures_defense_id_signatory_unique',
            'unique' => true,
            'cols' => ['defense_id', 'signatory'],
        ],
        [
            'table' => 'approval_signatures',
            'name' => 'approval_signatures_recorded_by_foreign',
            'unique' => false,
            'cols' => ['recorded_by'],
        ],
        [
            'table' => 'approvals',
            'name' => 'approvals_completed_by_foreign',
            'unique' => false,
            'cols' => ['completed_by'],
        ],
        [
            'table' => 'approvals',
            'name' => 'approvals_defense_id_unique',
            'unique' => true,
            'cols' => ['defense_id'],
        ],
        [
            'table' => 'comments',
            'name' => 'comments_author_id_foreign',
            'unique' => false,
            'cols' => ['author_id'],
        ],
        [
            'table' => 'comments',
            'name' => 'comments_document_version_id_parent_id_index',
            'unique' => false,
            'cols' => ['document_version_id', 'parent_id'],
        ],
        [
            'table' => 'comments',
            'name' => 'comments_parent_id_foreign',
            'unique' => false,
            'cols' => ['parent_id'],
        ],
        [
            'table' => 'comments',
            'name' => 'comments_resolved_by_foreign',
            'unique' => false,
            'cols' => ['resolved_by'],
        ],
        [
            'table' => 'consultation_attendances',
            'name' => 'consultation_attendances_consultation_id_team_member_id_unique',
            'unique' => true,
            'cols' => ['consultation_id', 'team_member_id'],
        ],
        [
            'table' => 'consultation_attendances',
            'name' => 'consultation_attendances_marked_by_foreign',
            'unique' => false,
            'cols' => ['marked_by'],
        ],
        [
            'table' => 'consultation_attendances',
            'name' => 'consultation_attendances_team_member_id_foreign',
            'unique' => false,
            'cols' => ['team_member_id'],
        ],
        [
            'table' => 'consultations',
            'name' => 'consultations_adviser_id_foreign',
            'unique' => false,
            'cols' => ['adviser_id'],
        ],
        [
            'table' => 'consultations',
            'name' => 'consultations_project_id_ended_at_index',
            'unique' => false,
            'cols' => ['project_id', 'ended_at'],
        ],
        [
            'table' => 'consultations',
            'name' => 'consultations_project_id_held_on_index',
            'unique' => false,
            'cols' => ['project_id', 'held_on'],
        ],
        [
            'table' => 'consultations',
            'name' => 'consultations_started_by_foreign',
            'unique' => false,
            'cols' => ['started_by'],
        ],
        [
            'table' => 'conversation_reads',
            'name' => 'conversation_reads_user_id_foreign',
            'unique' => false,
            'cols' => ['user_id'],
        ],
        [
            'table' => 'conversations',
            'name' => 'conversations_team_id_unique',
            'unique' => true,
            'cols' => ['team_id'],
        ],
        [
            'table' => 'conversations',
            'name' => 'conversations_user_high_id_foreign',
            'unique' => false,
            'cols' => ['user_high_id'],
        ],
        [
            'table' => 'conversations',
            'name' => 'conversations_user_low_id_user_high_id_unique',
            'unique' => true,
            'cols' => ['user_low_id', 'user_high_id'],
        ],
        [
            'table' => 'defenses',
            'name' => 'defenses_scheduled_at_index',
            'unique' => false,
            'cols' => ['scheduled_at'],
        ],
        [
            'table' => 'defenses',
            'name' => 'defenses_team_id_kind_unique',
            'unique' => true,
            'cols' => ['team_id', 'kind'],
        ],
        [
            'table' => 'defenses',
            'name' => 'defenses_term_id_foreign',
            'unique' => false,
            'cols' => ['term_id'],
        ],
        [
            'table' => 'diagrams',
            'name' => 'diagrams_created_by_foreign',
            'unique' => false,
            'cols' => ['created_by'],
        ],
        [
            'table' => 'diagrams',
            'name' => 'diagrams_team_id_index',
            'unique' => false,
            'cols' => ['team_id'],
        ],
        [
            'table' => 'diagrams',
            'name' => 'diagrams_updated_by_foreign',
            'unique' => false,
            'cols' => ['updated_by'],
        ],
        [
            'table' => 'document_versions',
            'name' => 'document_versions_document_id_number_unique',
            'unique' => true,
            'cols' => ['document_id', 'number'],
        ],
        [
            'table' => 'document_versions',
            'name' => 'document_versions_uploaded_by_foreign',
            'unique' => false,
            'cols' => ['uploaded_by'],
        ],
        [
            'table' => 'documents',
            'name' => 'documents_project_id_deliverable_unique',
            'unique' => true,
            'cols' => ['project_id', 'deliverable'],
        ],
        [
            'table' => 'documents',
            'name' => 'documents_reviewed_by_foreign',
            'unique' => false,
            'cols' => ['reviewed_by'],
        ],
        [
            'table' => 'evaluation_scores',
            'name' => 'evaluation_scores_scorer_id_foreign',
            'unique' => false,
            'cols' => ['scorer_id'],
        ],
        [
            'table' => 'evaluation_scores',
            'name' => 'evaluation_scores_unique_v2',
            'unique' => true,
            'cols' => ['defense_id', 'scorer_id', 'part', 'criterion', 'team_member_id'],
        ],
        [
            'table' => 'events',
            'name' => 'events_actor_id_foreign',
            'unique' => false,
            'cols' => ['actor_id'],
        ],
        [
            'table' => 'events',
            'name' => 'events_subject_type_subject_id_index',
            'unique' => false,
            'cols' => ['subject_type', 'subject_id'],
        ],
        [
            'table' => 'events',
            'name' => 'events_type_index',
            'unique' => false,
            'cols' => ['type'],
        ],
        [
            'table' => 'findings',
            'name' => 'findings_defense_id_foreign',
            'unique' => false,
            'cols' => ['defense_id'],
        ],
        [
            'table' => 'findings',
            'name' => 'findings_raised_by_foreign',
            'unique' => false,
            'cols' => ['raised_by'],
        ],
        [
            'table' => 'findings',
            'name' => 'findings_verified_by_foreign',
            'unique' => false,
            'cols' => ['verified_by'],
        ],
        [
            'table' => 'grades',
            'name' => 'grades_defense_id_team_member_id_unique',
            'unique' => true,
            'cols' => ['defense_id', 'team_member_id'],
        ],
        [
            'table' => 'grades',
            'name' => 'grades_issued_by_foreign',
            'unique' => false,
            'cols' => ['issued_by'],
        ],
        [
            'table' => 'grades',
            'name' => 'grades_team_member_id_foreign',
            'unique' => false,
            'cols' => ['team_member_id'],
        ],
        [
            'table' => 'instrument_reviews',
            'name' => 'instrument_reviews_instrument_id_unique',
            'unique' => true,
            'cols' => ['instrument_id'],
        ],
        [
            'table' => 'instrument_reviews',
            'name' => 'instrument_reviews_reviewer_id_foreign',
            'unique' => false,
            'cols' => ['reviewer_id'],
        ],
        [
            'table' => 'instruments',
            'name' => 'instruments_created_by_foreign',
            'unique' => false,
            'cols' => ['created_by'],
        ],
        [
            'table' => 'instruments',
            'name' => 'instruments_team_id_foreign',
            'unique' => false,
            'cols' => ['team_id'],
        ],
        [
            'table' => 'instruments',
            'name' => 'instruments_type_index',
            'unique' => false,
            'cols' => ['type'],
        ],
        [
            'table' => 'instruments',
            'name' => 'instruments_updated_by_foreign',
            'unique' => false,
            'cols' => ['updated_by'],
        ],
        [
            'table' => 'journals',
            'name' => 'journals_team_member_id_week_of_unique',
            'unique' => true,
            'cols' => ['team_member_id', 'week_of'],
        ],
        [
            'table' => 'mcp_tokens',
            'name' => 'mcp_tokens_token_hash_unique',
            'unique' => true,
            'cols' => ['token_hash'],
        ],
        [
            'table' => 'mcp_tokens',
            'name' => 'mcp_tokens_user_id_foreign',
            'unique' => false,
            'cols' => ['user_id'],
        ],
        [
            'table' => 'messages',
            'name' => 'messages_conversation_id_id_index',
            'unique' => false,
            'cols' => ['conversation_id', 'id'],
        ],
        [
            'table' => 'messages',
            'name' => 'messages_user_id_foreign',
            'unique' => false,
            'cols' => ['user_id'],
        ],
        [
            'table' => 'notifications',
            'name' => 'notifications_notifiable_id_notifiable_type_read_at_index',
            'unique' => false,
            'cols' => ['notifiable_id', 'notifiable_type', 'read_at'],
        ],
        [
            'table' => 'notifications',
            'name' => 'notifications_notifiable_type_notifiable_id_index',
            'unique' => false,
            'cols' => ['notifiable_type', 'notifiable_id'],
        ],
        [
            'table' => 'panel_members',
            'name' => 'panel_members_defense_id_user_id_unique',
            'unique' => true,
            'cols' => ['defense_id', 'user_id'],
        ],
        [
            'table' => 'panel_members',
            'name' => 'panel_members_user_id_foreign',
            'unique' => false,
            'cols' => ['user_id'],
        ],
        [
            'table' => 'peer_evaluations',
            'name' => 'peer_evaluations_evaluator_id_subject_id_unique',
            'unique' => true,
            'cols' => ['evaluator_id', 'subject_id'],
        ],
        [
            'table' => 'peer_evaluations',
            'name' => 'peer_evaluations_subject_id_foreign',
            'unique' => false,
            'cols' => ['subject_id'],
        ],
        [
            'table' => 'permission_overrides',
            'name' => 'permission_overrides_role_permission_unique',
            'unique' => true,
            'cols' => ['role', 'permission'],
        ],
        [
            'table' => 'project_staff',
            'name' => 'project_staff_project_id_user_id_type_unique',
            'unique' => true,
            'cols' => ['project_id', 'user_id', 'type'],
        ],
        [
            'table' => 'project_staff',
            'name' => 'project_staff_user_id_foreign',
            'unique' => false,
            'cols' => ['user_id'],
        ],
        [
            'table' => 'projects',
            'name' => 'projects_code_unique',
            'unique' => true,
            'cols' => ['code'],
        ],
        [
            'table' => 'projects',
            'name' => 'projects_team_id_unique',
            'unique' => true,
            'cols' => ['team_id'],
        ],
        [
            'table' => 'projects',
            'name' => 'projects_term_id_foreign',
            'unique' => false,
            'cols' => ['term_id'],
        ],
        [
            'table' => 'rubric_criteria',
            'name' => 'rubric_criteria_kind_part_position_index',
            'unique' => false,
            'cols' => ['kind', 'part', 'position'],
        ],
        [
            'table' => 'sessions',
            'name' => 'sessions_last_activity_index',
            'unique' => false,
            'cols' => ['last_activity'],
        ],
        [
            'table' => 'sessions',
            'name' => 'sessions_user_id_index',
            'unique' => false,
            'cols' => ['user_id'],
        ],
        [
            'table' => 'student_documents',
            'name' => 'student_documents_user_id_updated_at_index',
            'unique' => false,
            'cols' => ['user_id', 'updated_at'],
        ],
        [
            'table' => 'team_members',
            'name' => 'team_members_team_id_left_at_index',
            'unique' => false,
            'cols' => ['team_id', 'left_at'],
        ],
        [
            'table' => 'team_members',
            'name' => 'team_members_team_id_user_id_unique',
            'unique' => true,
            'cols' => ['team_id', 'user_id'],
        ],
        [
            'table' => 'team_members',
            'name' => 'team_members_user_id_foreign',
            'unique' => false,
            'cols' => ['user_id'],
        ],
        [
            'table' => 'teams',
            'name' => 'teams_created_by_foreign',
            'unique' => false,
            'cols' => ['created_by'],
        ],
        [
            'table' => 'teams',
            'name' => 'teams_join_code_unique',
            'unique' => true,
            'cols' => ['join_code'],
        ],
        [
            'table' => 'teams',
            'name' => 'teams_term_id_alias_unique',
            'unique' => true,
            'cols' => ['term_id', 'alias'],
        ],
        [
            'table' => 'terms',
            'name' => 'terms_school_year_semester_unique',
            'unique' => true,
            'cols' => ['school_year', 'semester'],
        ],
        [
            'table' => 'user_ai_settings',
            'name' => 'user_ai_settings_user_id_unique',
            'unique' => true,
            'cols' => ['user_id'],
        ],
        [
            'table' => 'users',
            'name' => 'users_email_unique',
            'unique' => true,
            'cols' => ['email'],
        ],
        [
            'table' => 'users',
            'name' => 'users_role_index',
            'unique' => false,
            'cols' => ['role'],
        ],
        [
            'table' => 'users',
            'name' => 'users_student_no_unique',
            'unique' => true,
            'cols' => ['student_no'],
        ],
    ];

    public function up(): void
    {
        $db = DB::getDatabaseName();

        if (! $this->hasColumn($db, 'users', 'uuid_new')) {
            return; // not a half-converted database
        }

        foreach (self::TABLES as $table) {
            if (! $this->hasColumn($db, $table, 'uuid_new') || ! $this->isNumeric($this->type($db, $table, 'id'))) {
                throw new RuntimeException("Cannot repair: `$table` is not in the half-converted state (it has no numeric id with a uuid_new column). Restore the database from the backup instead.");
            }
        }

        foreach (self::LINKS as $link) {
            $this->restoreLink($db, $link);
        }

        foreach (self::TABLES as $table) {
            DB::statement("alter table `$table` drop column `uuid_new`");
        }

        foreach (self::COMPOSITE_KEYS as $table => $columns) {
            if (! $this->hasIndex($db, $table, 'PRIMARY')) {
                DB::statement("alter table `$table` add primary key (".implode(', ', array_map(fn ($c) => "`$c`", $columns)).')');
            }
        }

        foreach (self::INDEXES as $index) {
            if (! $this->hasIndex($db, $index['table'], $index['name'])) {
                $cols = implode(', ', array_map(fn ($c) => "`$c`", $index['cols']));
                DB::statement("alter table `{$index['table']}` add ".($index['unique'] ? 'unique ' : '')."index `{$index['name']}` ($cols)");
            }
        }

        foreach (self::LINKS as $link) {
            if ($link['fk'] && ! $this->hasForeignKey($db, $link['table'], $link['fk'])) {
                DB::statement("alter table `{$link['table']}` add constraint `{$link['fk']}` foreign key (`{$link['col']}`) references `{$link['parent']}` (`id`) on delete {$link['rule']}");
            }
        }
    }

    public function down(): void
    {
        // Nothing to undo: this only puts the original numeric ids back.
    }

    private function restoreLink(string $db, array $link): void
    {
        ['table' => $t, 'col' => $c] = $link;

        if ($this->isNumeric($this->type($db, $t, $c))) {
            return; // this link was never converted, or is already restored
        }

        $old = $c.'__old';
        if ($this->hasColumn($db, $t, $old)) {
            DB::statement("alter table `$t` drop column `$old`");
        }
        DB::statement("alter table `$t` add column `$old` bigint unsigned null");

        if ($link['parent'] === '*') {
            foreach (self::MORPH as $class => $parent) {
                if ($this->hasColumn($db, $parent, 'uuid_new')) {
                    DB::statement("update `$t` join `$parent` as p on `$t`.`$c` = p.`uuid_new` set `$t`.`$old` = p.`id` where `$t`.`subject_type` = ?", [$class]);
                }
            }
        } else {
            DB::statement("update `$t` join `{$link['parent']}` as p on `$t`.`$c` = p.`uuid_new` set `$t`.`$old` = p.`id`");
        }

        // "None" was stored as 0 and became the all-zero UUID.
        if (! $link['null'] && $link['default'] === '0' || $link['parent'] === '*') {
            DB::statement("update `$t` set `$old` = 0 where `$old` is null and `$c` = ?", [self::NONE]);
        }

        $left = DB::selectOne("select count(*) as n from `$t` where `$old` is null and `$c` is not null and `$c` <> ?", [self::NONE])->n;
        if ($left > 0 && ! $link['null']) {
            throw new RuntimeException("Cannot repair `$t`.`$c`: $left rows point at a record that no longer exists.");
        }

        DB::statement("alter table `$t` drop column `$c`");
        $definition = $link['null'] ? 'null' : 'not null'.($link['default'] !== null ? ' default '.$link['default'] : '');
        DB::statement("alter table `$t` change `$old` `$c` bigint unsigned $definition");
    }

    private function type(string $db, string $table, string $column): ?string
    {
        $row = DB::selectOne('select data_type as t from information_schema.columns where table_schema = ? and table_name = ? and column_name = ?', [$db, $table, $column]);

        return $row ? strtolower($row->t) : null;
    }

    private function hasColumn(string $db, string $table, string $column): bool
    {
        return $this->type($db, $table, $column) !== null;
    }

    private function isNumeric(?string $type): bool
    {
        return in_array($type, ['bigint', 'int', 'integer', 'smallint', 'mediumint'], true);
    }

    private function hasIndex(string $db, string $table, string $name): bool
    {
        return DB::selectOne('select 1 as x from information_schema.statistics where table_schema = ? and table_name = ? and index_name = ? limit 1', [$db, $table, $name]) !== null;
    }

    private function hasForeignKey(string $db, string $table, string $name): bool
    {
        return DB::selectOne('select 1 as x from information_schema.table_constraints where table_schema = ? and table_name = ? and constraint_name = ? and constraint_type = ? limit 1', [$db, $table, $name, 'FOREIGN KEY']) !== null;
    }
};
