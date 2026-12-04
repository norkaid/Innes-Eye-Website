<?php

namespace App\Controllers\Admin;

use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;

/**
 * Staff accounts and role assignment. Guards against privilege escalation:
 *  - staff can only grant roles whose permissions they already hold;
 *  - staff cannot change their own roles or deactivate themselves;
 *  - the last active Super Admin cannot be removed or deactivated.
 */
class StaffController
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): string
    {
        $q = mb_substr($request->string('q'), 0, 100);
        $staff = User::query()->staff()->search($q ?: null)
            ->orderByDesc('is_active')->orderBy('first_name')->paginate(25);

        return view('admin/staff/index', ['staff' => $staff, 'roles' => Role::query()->orderByDesc('rank')->get()]);
    }

    public function create(Request $request): string
    {
        return view('admin/staff/form', ['member' => new User(), 'roles' => $this->assignableRoles(auth_user()), 'selected' => []]);
    }

    public function store(Request $request): Response
    {
        $actor = auth_user();
        $data = validate($request, [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', 'password'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', $this->inAssignable($actor)],
        ], ['roles.*.in' => 'You cannot assign a role with permissions you do not hold.']);

        $member = DB::transaction(function () use ($data) {
            $member = new User(array_intersect_key($data, array_flip(['first_name', 'last_name', 'email', 'phone', 'password'])));
            $member->account_type = User::TYPE_STAFF;
            $member->is_active = true;
            $member->save();
            $member->syncRoles(array_map('intval', $data['roles']));

            return $member;
        });
        $this->audit->log('staff.created', $member, ['roles' => $member->roles()->pluck('slug')]);

        return redirect_route('admin.staff.index')->with('success', "Staff account for {$member->name} created. Ask them to change their password after first sign-in.");
    }

    public function edit(Request $request, string $staff): string
    {
        $staff = $this->findStaff($staff);
        $this->ensureManageable(auth_user(), $staff);

        return view('admin/staff/form', [
            'member' => $staff,
            'roles' => $this->assignableRoles(auth_user()),
            'selected' => array_map(fn (Role $r) => (int) $r->id, $staff->roles),
        ]);
    }

    public function update(Request $request, string $staff): Response
    {
        $actor = auth_user();
        $staff = $this->findStaff($staff);
        $this->ensureManageable($actor, $staff);
        $isSelf = $actor->id === $staff->id;

        $data = validate($request, [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$staff->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'confirmed', 'password'],
            'roles' => [$isSelf ? 'prohibited' : 'required', 'array', 'min:1'],
            'roles.*' => ['integer', $this->inAssignable($actor)],
        ], [
            'roles.prohibited' => 'You cannot change your own roles.',
            'roles.*.in' => 'You cannot assign a role with permissions you do not hold.',
        ]);

        DB::transaction(function () use ($staff, $data, $isSelf) {
            $staff->fill(array_intersect_key($data, array_flip(['first_name', 'last_name', 'email', 'phone'])));
            if (! empty($data['password'])) {
                $staff->password = $data['password'];
            }
            $staff->save();

            if (! $isSelf) {
                $roleIds = array_map('intval', $data['roles']);
                $superAdminId = (int) Role::query()->where('slug', 'super-admin')->value('id');
                if ($staff->hasRole('super-admin') && ! in_array($superAdminId, $roleIds, true) && $this->activeSuperAdminCount() <= 1) {
                    throw ValidationException::withMessages(['roles' => 'There must be at least one active Super Admin.']);
                }
                $staff->syncRoles($roleIds);
            }
        });
        $this->audit->log('staff.updated', $staff, ['roles' => $staff->roles()->pluck('slug'), 'password_changed' => ! empty($data['password'])]);

        return redirect_route('admin.staff.index')->with('success', "Staff account for {$staff->name} saved.");
    }

    public function toggle(Request $request, string $staff): Response
    {
        $actor = auth_user();
        $staff = $this->findStaff($staff);
        $this->ensureManageable($actor, $staff);
        if ($actor->id === $staff->id) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }
        if ($staff->is_active && $staff->hasRole('super-admin') && $this->activeSuperAdminCount() <= 1) {
            return back()->with('error', 'There must be at least one active Super Admin.');
        }
        $staff->is_active = ! $staff->is_active;
        $staff->save();
        $this->audit->log($staff->is_active ? 'staff.activated' : 'staff.deactivated', $staff);

        return back()->with('success', $staff->is_active ? "{$staff->name} can sign in again." : "{$staff->name} has been deactivated and can no longer sign in.");
    }

    /** Roles whose permissions are a subset of the actor's own permissions. @return list<Role> */
    private function assignableRoles(User $actor): array
    {
        $own = $actor->permissions();
        $isSuper = $actor->isSuperAdmin();
        $rank = $actor->highestRoleRank();

        return array_values(array_filter(Role::query()->orderByDesc('rank')->get(), function (Role $role) use ($isSuper, $own, $rank) {
            if ($isSuper) {
                return true;
            }
            $perms = $role->permissions();

            return ! in_array('*', $perms, true) && array_diff($perms, $own) === [] && $role->rank <= $rank;
        }));
    }

    /** Validation rule: the role id must be one the actor may assign. */
    private function inAssignable(User $actor): string
    {
        return 'in:'.implode(',', array_map(fn (Role $r) => (string) $r->id, $this->assignableRoles($actor)));
    }

    private function findStaff(string $id): User
    {
        $user = User::find((int) $id);
        abort_unless($user !== null && $user->isStaff(), 404);

        return $user;
    }

    private function ensureManageable(User $actor, User $target): void
    {
        // A non-super-admin may not edit someone more privileged than themselves.
        if (! $actor->isSuperAdmin() && $target->highestRoleRank() > $actor->highestRoleRank()) {
            abort(403);
        }
    }

    private function activeSuperAdminCount(): int
    {
        return User::query()->staff()->where('is_active', true)
            ->whereRaw('`users`.`id` IN (SELECT ru.user_id FROM role_user ru JOIN roles r ON r.id = ru.role_id WHERE r.slug = ?)', ['super-admin'])
            ->count();
    }
}
