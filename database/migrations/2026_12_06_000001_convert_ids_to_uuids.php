<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Existing databases only (a fresh install creates UUID tables directly and this skips itself).
 * Every table's numeric id becomes a UUID (char(36)), and every column that points at one follows. The tables and
 * the links are read from the database itself, so nothing here lists them by hand, except the few links that are
 * not real foreign keys (they are named in $loose). Existing rows keep their relations: each gets a UUID first,
 * and each link is filled in by joining on the old number before the number is dropped.
 */
return new class extends Migration
{
    /** Tables that keep their own id (queues and framework tables). */
    private const SKIP = ['migrations', 'jobs', 'failed_jobs', 'job_batches', 'sessions', 'notifications', 'cache', 'cache_locks', 'password_reset_tokens'];

    /** Links that are not foreign keys: [table, column, parent table, optional type column and its model class]. */
    private const LOOSE = [
        ['events', 'subject_id', '*', 'subject_type', '*'],
        ['conversation_reads', 'last_read_message_id', 'messages', null, null],
        ['evaluation_scores', 'team_member_id', 'team_members', null, null],
        ['sessions', 'user_id', 'users', null, null],
        ['notifications', 'notifiable_id', 'users', 'notifiable_type', 'App\\Models\\User'],
    ];

    public const NONE = '00000000-0000-0000-0000-000000000000';

    public function up(): void
    {
        $db = DB::getDatabaseName();

        // A fresh install already creates UUID tables; only a database that still has numeric ids is converted.
        $type = DB::selectOne('select data_type as t from information_schema.columns where table_schema = ? and table_name = ? and column_name = ?', [$db, 'users', 'id']);
        if ($type === null || ! in_array(strtolower($type->t), ['bigint', 'int', 'integer'], true)) {
            return;
        }
        $tables = collect(DB::select('select table_name as t from information_schema.columns where table_schema = ? and column_name = ? and data_type in (?, ?, ?)', [$db, 'id', 'bigint', 'int', 'integer']))
            ->pluck('t')->diff(self::SKIP)->values()->all();

        // 1. What the database says about itself, captured before anything changes.
        $links = [];
        foreach (DB::select('select k.table_name t, k.column_name c, k.referenced_table_name p, k.constraint_name n, r.delete_rule d, col.is_nullable nl
            from information_schema.key_column_usage k
            join information_schema.referential_constraints r on r.constraint_schema = k.table_schema and r.constraint_name = k.constraint_name and r.table_name = k.table_name
            join information_schema.columns col on col.table_schema = k.table_schema and col.table_name = k.table_name and col.column_name = k.column_name
            where k.table_schema = ? and k.referenced_table_name is not null', [$db]) as $r) {
            $links[] = ['table' => $r->t, 'col' => $r->c, 'parent' => $r->p, 'fk' => $r->n, 'rule' => $r->d, 'null' => $r->nl === 'YES', 'type' => null, 'class' => null];
        }
        foreach (self::LOOSE as [$t, $c, $p, $typeCol, $class]) {
            $null = DB::selectOne('select is_nullable nl from information_schema.columns where table_schema = ? and table_name = ? and column_name = ?', [$db, $t, $c]);
            if ($null !== null) {
                $links[] = ['table' => $t, 'col' => $c, 'parent' => $p, 'fk' => null, 'rule' => null, 'null' => $null->nl === 'YES', 'type' => $typeCol, 'class' => $class];
            }
        }
        $links = array_values(array_filter($links, fn ($l) => $l['parent'] === '*' || in_array($l['parent'], $tables, true)));

        $indexes = [];
        foreach (array_unique(array_merge($tables, array_column($links, 'table'))) as $t) {
            foreach (DB::select('select index_name n, non_unique u, column_name c, seq_in_index s from information_schema.statistics where table_schema = ? and table_name = ? and index_name <> ? order by index_name, seq_in_index', [$db, $t, 'PRIMARY']) as $i) {
                $indexes[$t][$i->n]['unique'] = ! $i->u;
                $indexes[$t][$i->n]['cols'][] = $i->c;
            }
        }

        // 2. Drop the foreign keys and every ordinary index; they are rebuilt on the new columns at the end.
        foreach ($links as $l) {
            if ($l['fk']) {
                DB::statement("alter table `{$l['table']}` drop foreign key `{$l['fk']}`");
            }
        }
        foreach ($indexes as $t => $list) {
            foreach (array_keys($list) as $name) {
                DB::statement("alter table `$t` drop index `$name`");
            }
        }

        // 3. Give every row its UUID.
        foreach ($tables as $t) {
            DB::statement("alter table `$t` add column `uuid_new` char(36) null");
            // Time-ordered UUIDs, handed out in the old numeric order, so "newer sorts later" still holds.
            foreach (DB::table($t)->orderBy('id')->pluck('id') as $old) {
                DB::table($t)->where('id', $old)->update(['uuid_new' => (string) Str::uuid7()]);
            }
        }

        // 4. Point every link at the parent's UUID, using the old number to find it.
        foreach ($links as $l) {
            $t = $l['table'];
            DB::statement("alter table `$t` add column `{$l['col']}_uuid` char(36) null");
            // A link to "any" model (the audit log's subject) is resolved one model class at a time.
            $targets = $l['parent'] === '*'
                ? collect(DB::table($t)->distinct()->pluck($l['type']))->mapWithKeys(fn ($type) => [$type => class_exists((string) $type) ? (new ((string) $type))->getTable() : null])->filter(fn ($table) => in_array($table, $tables, true))
                : collect([$l['class'] => $l['parent']]);
            foreach ($targets as $type => $parent) {
                $extra = $l['type'] ? " and `$t`.`{$l['type']}` = ".DB::getPdo()->quote((string) $type) : '';
                DB::statement("update `$t` join `$parent` as p on `$t`.`{$l['col']}` = p.`id`$extra set `$t`.`{$l['col']}_uuid` = p.`uuid_new`");
            }
        }

        // A link that was 0 meant "none" (a score about the whole team). It becomes the all-zero UUID, the same "none".
        foreach ($links as $l) {
            if (! $l['null'] && ! $l['fk']) {
                DB::statement("update `{$l['table']}` set `{$l['col']}_uuid` = ? where `{$l['col']}_uuid` is null", [self::NONE]);
            }
        }

        // 5. Swap the columns: UUID becomes the id, and each link column becomes its UUID twin.
        foreach ($links as $l) {
            $t = $l['table'];
            DB::statement("alter table `$t` drop column `{$l['col']}`");
            DB::statement("alter table `$t` change `{$l['col']}_uuid` `{$l['col']}` char(36) ".($l['null'] ? 'null' : ($l['fk'] ? 'not null' : "not null default '".self::NONE."'")));
        }
        foreach ($tables as $t) {
            DB::statement("alter table `$t` drop column `id`");
            DB::statement("alter table `$t` change `uuid_new` `id` char(36) not null");
            DB::statement("alter table `$t` add primary key (`id`)");
        }

        // Rubric criterion keys are ids too, so the column that holds them must fit a UUID.
        DB::statement("alter table `evaluation_scores` modify `criterion` varchar(40) not null default ''");

        // 6. Put the indexes and foreign keys back.
        foreach ($indexes as $t => $list) {
            foreach ($list as $name => $i) {
                $cols = implode(', ', array_map(fn ($c) => "`$c`", $i['cols']));
                DB::statement('alter table `'.$t.'` add '.($i['unique'] ? 'unique ' : '')."index `$name` ($cols)");
            }
        }
        foreach ($links as $l) {
            if ($l['fk']) {
                DB::statement("alter table `{$l['table']}` add constraint `{$l['fk']}` foreign key (`{$l['col']}`) references `{$l['parent']}` (`id`) on delete {$l['rule']}");
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Converting ids to UUIDs cannot be undone. Restore the database from the backup taken before it ran.');
    }
};
