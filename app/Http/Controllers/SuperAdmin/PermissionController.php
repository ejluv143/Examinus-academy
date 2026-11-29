<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Services\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Roles and permissions: what faculty, coordinators and admins may open and do. */
class PermissionController extends Controller
{
    public function __construct(private Permissions $permissions) {}

    public function index()
    {
        return view('super-admin.permissions', [
            'matrix' => $this->permissions->matrix(),
            'roles' => Permission::editableRoles(),
            'groups' => collect(Permission::cases())->groupBy(fn (Permission $p) => $p->group()),
            'locked' => Permission::defaultsFor(UserRole::SuperAdmin),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(['grants' => ['nullable', 'array'], 'grants.*' => ['array'], 'grants.*.*' => ['string']]);

        $changes = $this->permissions->save((array) $request->input('grants', []), $request->user());

        return back()->with('status', $changes ? count($changes).' '.str('permission')->plural(count($changes)).' changed.' : 'Nothing changed.');
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->permissions->reset($request->user());

        return back()->with('status', 'Every role is back to its default permissions.');
    }
}
