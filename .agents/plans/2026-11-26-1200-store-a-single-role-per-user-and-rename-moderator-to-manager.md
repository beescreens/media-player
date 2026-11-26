# Store a single role per user, and rename moderator to manager

<!-- plan-id: 69006214-bd75-4c8b-be02-1b93e5268f14 -->

- Date: 2026-11-26 12:00 UTC
- Agent: Claude Code
- Status: approved

## Initial request

> Yes, switch to a single role column. Rename "moderator" to "manager".

## Discussion

None.

## Final plan

<!-- final-plan -->

# Store a single role per user, and rename moderator to manager

## Context

Roles were stored in a separate `user_roles` table so that a user could hold several roles. The roles are levels (an administrator can do everything a manager can), so one nullable `role` column on `users` is enough and simpler. "Moderator" becomes "manager". Nothing is deployed or committed yet, so the initial migration is edited again.

## Steps

1. **Migration** `database/migrations/0001_01_01_000000_create_users_table.php`: remove the `user_roles` table (and its `dropIfExists`); add a nullable `role` string to `users`, after `email`.

2. **Enum** `app/Enums/Role.php`: `Manager = 'manager'`, `Administrator = 'administrator'` (lowest first), with `isAtLeast(Role $role): bool` comparing their level (declaration order, so a new role is placed by where it is declared).

3. **Model** `app/Models/User.php`: cast `role` to `Role`; not fillable, so signing in can never set it. Replace the roles methods with `hasRole(Role $role): bool` (true for that role or a higher one) . Delete `app/Models/UserRole.php`. Factory: `withRole(Role)` becomes a plain state.

4. **Commands** (renamed, since a user has one role):
   - `user:set-role {user} {role}` replaces `user:grant-role` (replaces any current role; role prompted from the enum when missing).
   - `user:remove-role {user}` replaces `user:revoke-role`.
   - `user:list`: a single "Role" column.
   - The shared trait keeps the user lookup (ID or email, ambiguous email refused) and the role lookup; renamed to match (`ResolvesUsersAndRoles`).

5. **Tests** `tests/Feature/UserRoleCommandsTest.php`: set by ID and by email, setting replaces the previous role, removing, prompting for the role, unknown user/role and ambiguous email fail, listing. New cases for the levels: an administrator has the manager role, a manager does not have the administrator role, a user without a role has neither.

6. `composer format`, `php artisan migrate:fresh`.

No commit unless requested.

## Verification

- `php artisan test --compact`
- `grep -rni "moderator\|user_roles\|UserRole\b\|grant-role\|revoke-role" app database tests` finds nothing
- `php artisan list user` shows `user:list`, `user:remove-role`, `user:set-role`

## Outcome

<!-- outcome -->

> Each user now has a single `role` column, and "moderator" is renamed "manager". All 53 tests pass, and I reset your local database with `migrate:fresh`.
>
> **Database:** the `user_roles` table and the `UserRole` model are gone. `users` has a nullable `role` column.
>
> **Levels:** [Role.php](app/Enums/Role.php) declares `Manager` first, then `Administrator`. A role includes the rights of every role declared before it. So `$user->hasRole(Role::Manager)` is true for managers and administrators, and false for users without a role. To add a role later, declare it at its level in the enum.
>
> **Safety:** `role` isn't fillable in [User.php](app/Models/User.php), so signing in can never set or clear it. A test checks this.
>
> **Commands:** since a user has only one role, they're renamed:
> - `user:set-role <id-or-email> <role>` replaces the current role. If you leave out the role, it asks for it.
> - `user:remove-role <id-or-email>` clears it.
> - `user:list` shows one Role column.
>
> The tests cover setting, replacing and removing roles, the levels, the error cases, and the role surviving sign-in.
>
> Nothing is committed.
