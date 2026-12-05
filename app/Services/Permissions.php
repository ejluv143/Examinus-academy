<?php

namespace App\Services;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Role permissions: the defaults in the Permission enum, adjusted by the overrides a super admin saved. */
class Permissions
{
    /** @var array<string, bool>|null role.permission => granted */
    private ?array $overrides = null;

    public function allows(UserRole $role, Permission $permission): bool
    {
        if (! in_array($role, Permission::editableRoles(), true)) {
            return in_array($permission, Permission::defaultsFor($role), true);
        }

        return $this->overrides()[$role->value.'.'.$permission->value]
            ?? in_array($permission, Permission::defaultsFor($role), true);
    }

    /** @return array<string, array<string, bool>> permission => [role => granted] for the editable roles */
    public function matrix(): array
    {
        $out = [];
        foreach (Permission::cases() as $p) {
            foreach (Permission::editableRoles() as $role) {
                $out[$p->value][$role->value] = $this->allows($role, $p);
            }
        }

        return $out;
    }

    /**
     * Save the matrix. $granted is role => [permission values that are on]. Only differences from the
     * defaults are stored. Returns the changes as ['role.permission' => bool].
     */
    public function save(array $granted, User $actor): array
    {
        $before = $this->matrix();
        $changes = [];

        DB::transaction(function () use ($granted, &$changes, $before) {
            foreach (Permission::editableRoles() as $role) {
                $on = $granted[$role->value] ?? [];
                foreach (Permission::cases() as $p) {
                    $want = in_array($p->value, $on, true);
                    $default = in_array($p, Permission::defaultsFor($role), true);
                    $key = ['role' => $role->value, 'permission' => $p->value];

                    if ($want === $default) {
                        DB::table('permission_overrides')->where($key)->delete();
                    } else {
                        DB::table('permission_overrides')->where($key)->exists()
                            ? DB::table('permission_overrides')->where($key)->update(['granted' => $want, 'updated_at' => now()])
                            : DB::table('permission_overrides')->insert($key + ['id' => (string) Str::uuid7(), 'granted' => $want, 'updated_at' => now(), 'created_at' => now()]);
                    }

                    if ($want !== $before[$p->value][$role->value]) {
                        $changes[$role->value.'.'.$p->value] = $want;
                    }
                }
            }
        });

        $this->flush();
        if ($changes) {
            Event::record('permissions.updated', $actor, $actor, null, $changes);
        }

        return $changes;
    }

    public function reset(User $actor): void
    {
        DB::table('permission_overrides')->delete();
        $this->flush();
        Event::record('permissions.reset', $actor, $actor);
    }

    public function flush(): void
    {
        $this->overrides = null;
    }

    private function overrides(): array
    {
        if ($this->overrides === null) {
            $this->overrides = [];
            if (Schema::hasTable('permission_overrides')) {
                foreach (DB::table('permission_overrides')->get() as $row) {
                    $this->overrides[$row->role.'.'.$row->permission] = (bool) $row->granted;
                }
            }
        }

        return $this->overrides;
    }
}
