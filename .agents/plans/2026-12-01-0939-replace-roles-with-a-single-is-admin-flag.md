# Replace roles with a single `is_admin` flag

<!-- plan-id: b81faa16-e0a6-4c5b-abe0-b33cb3f9483e -->

- Date: 2026-12-01 09:39 UTC
- Agent: Claude Code
- Status: approved

## Initial request

> Instead of roles, I want a single `is_admin` boolean for admin users. Roles will come back later.

## Discussion

**Claude:**

> This is a different task, so I'll start a fresh plan. First, every place roles are used:

**Question:** The CLI has `user:set-role {user} {role}` and `user:remove-role {user}`. What should they become with an `is_admin` boolean?

- user:grant-admin / revoke-admin (Recommended): Two commands taking the user ID or email: `php artisan user:grant-admin 3`, `php artisan user:revoke-admin 3`. Mirrors the current set/remove pair; no role argument or prompt.
- One user:admin with --revoke: `php artisan user:admin 3` grants, `php artisan user:admin 3 --revoke` revokes.

**Answer:**

> user:grant-admin / revoke-admin (Recommended)

**Question:** How should administrators change another user's admin status on the /admin/users page (today a role dropdown per row)?

- Switch per row (Recommended): A Flux switch in an "Administrator" column; toggling it saves and shows a toast. Your own row shows a read-only badge, as today.
- Badge + menu action: An "Administrator" badge, and a row action button "Make administrator" / "Remove administrator".

**Answer:**

> Switch per row (Recommended)

**Question:** What should happen to the Role enum and its code (`App\Enums\Role`, `hasRole()`, `isAtLeast()`, the `ui.common.roles` translations) while roles are on hold?

- Delete it (Recommended): Remove it entirely; git history keeps it for when roles come back. No dead code to maintain or test.
- Keep the enum file: Keep `App\Enums\Role` unused, remove everything else.

**Answer:**

> Delete it (Recommended)

## Final plan

<!-- final-plan -->

# Replace roles with a single `is_admin` flag

## Context

Users currently have a nullable `role` (`manager` / `administrator`, `App\Enums\Role`, levels via `isAtLeast()`). Only "administrator" is actually used (admin users page, menu link). Roles will come back later, but for now a single boolean `is_admin` is simpler. Nothing is deployed, so the initial migration is edited in place (as before).

Decisions made with the user:

- CLI: `user:grant-admin {user}` and `user:revoke-admin {user}` replace `user:set-role` / `user:remove-role`.
- Admin page: a Flux switch per row in an "Administrator" column; own row shows a read-only badge.
- Delete the `Role` enum and all role code (git history keeps it).

## Changes

1. **Migration** `database/migrations/0001_01_01_000000_create_users_table.php`: replace the `role` enum with `$table->boolean('is_admin')->default(false)`.

2. **Model** `app/Models/User.php`: cast `is_admin` to `boolean`; remove `hasRole()` and the `Role` import; class docblock: "`is_admin` is not fillable: it is only set by the user:grant-admin / user:revoke-admin commands and the users page." Callers use `$user->is_admin` directly.

3. **Delete** `app/Enums/Role.php`.

4. **Factory** `database/factories/UserFactory.php`: `withRole(Role)` → `admin()` state (`['is_admin' => true]`).

5. **Policy** `app/Policies/UserPolicy.php`: `viewAny` → `$user->is_admin`; rename `updateRole` → `updateAdmin` (`$user->is_admin && $user->isNot($model)`); update docblocks.

6. **Commands** (`app/Console/Commands/`):
   - Rename `SetUserRole.php` → `GrantAdmin.php` (`user:grant-admin {user : The ID or email of the user}`, "Make a user an administrator"; output `[name] is now an administrator.`) and `RemoveUserRole.php` → `RevokeAdmin.php` (`user:revoke-admin`, output `[name] is no longer an administrator.`). Neither prompts any more, so drop `PromptsForMissingInput`.
   - Rename the trait `Concerns/ResolvesUsersAndRoles.php` → `Concerns/ResolvesUsers.php`, keeping only `resolveUser()`; its not-found message becomes "…must sign in once before they can be made an administrator."
   - `ListUsers.php`: column `Role` → `Admin` showing `Yes` / empty; description "List the users".

7. **Admin page** `resources/views/pages/admin/⚡users.blade.php`:
   - `updateRole(int, string)` → `updateAdmin(int $userId, bool $isAdmin)`: `findOrFail`, `authorize('updateAdmin', $user)`, `forceFill(['is_admin' => $isAdmin])->save()`, toast `ui.admin.users.admin_updated`. No enum validation needed (typed bool).
   - Column "Role" → "Administrator": `@can('updateAdmin', $user)` → `<flux:switch :checked="$user->is_admin" wire:change="updateAdmin({{ $user->id }}, $event.target.checked)" :aria-label="…' - '.$user->displayName()" />` (check exact `flux:switch` attributes with `search-docs` / fluxui skill); otherwise a badge "Administrator" / "Not an administrator" plus the existing "You cannot change your own status." text.

8. **User menu** `resources/views/components/user-menu.blade.php`: show an "Administrator" badge when `auth()->user()->is_admin` (instead of the role badge). The `@can('viewAny', User::class)` link stays.

9. **Translations** `lang/en/ui.php`, `lang/fr/ui.php`: remove `common.roles`; add `common.administrator` ("Administrator" / "Administrateur"); admin page: description "Choose who can administer the application." / FR equivalent, `table.columns.role` → `table.columns.administrator`, `no_role` → `not_admin` ("Not an administrator" / "Pas administrateur"), `own_role` → `own_status` ("You cannot change your own administrator status." / FR), `role_updated` → `admin_updated` ("Administrator status of :name updated." / FR).

10. **Seeder** `database/seeders/DevelopmentSeeder.php`: `withRole(Administrator)->count(2)` → `admin()->count(2)`; drop the managers line (fold the 5 into ordinary users).

11. **README**: step 12 becomes "Make yourself an administrator… `php artisan user:grant-admin <id-or-email>`"; adjust any other role wording.

## Tests

- **Rename** `tests/Feature/UserRoleCommandsTest.php` → `tests/Feature/AdminCommandsTest.php` (git mv; same tests, adapted): grant by ID or email; revoke; unknown user ID/email fails for both commands; shared email must use ID; `user:list` shows the Admin column; `is_admin` is not mass-assignable (`update(['is_admin' => false, …])` leaves it true); new users are not admins by default. Drop the role-prompt, role-level and database-enum tests (no longer meaningful).
- `AdminUsersPageTest.php`: non-admins get 403; admins see switches checked/unchecked; `updateAdmin` grants and revokes; cannot change own status (forbidden, value unchanged, text shown); non-admins forbidden calling `updateAdmin` directly.
- `HomePageTest.php`: menu shows the "Administrator"/"Administrateur" badge only for admins; users-page link only for admins.
- `DevelopmentSeederTest.php`: seeder creates admins and non-admins (and both providers).

## Verification

- `grep -rni "role" app database resources routes lang tests README.md` returns nothing relevant.
- `php artisan config:clear && php artisan test --compact` (full suite), `vendor/bin/pint --dirty --format agent`.
- Locally: `php artisan migrate:fresh --seed --seeder=DevelopmentSeeder`, `php artisan user:grant-admin <you>`, open `/admin/users`, toggle a switch, check the toast and that your own row is read-only.

## Outcome

<!-- outcome -->

> Roles are gone: users now have a single `is_admin` flag, and the full suite passes (87 tests) with Pint clean. I haven't clicked through the users page in a browser.
>
> **What changed**
> - **Database:** the `role` column is now `is_admin` (boolean, false by default), edited in the initial migration as before. The `Role` enum and `hasRole()` are deleted.
> - **Commands:** `php artisan user:grant-admin <id-or-email>` and `user:revoke-admin <id-or-email>` replace `user:set-role` and `user:remove-role`. `user:list` now has an "Admin" column showing "Yes" for administrators.
> - **Users page:** each row has an on/off switch in an "Administrator" column, and changing it shows a confirmation message. Your own row shows a read-only badge, so an administrator can't remove their own rights. Each switch sends the opposite of its current state, rather than reading the state from the browser.
> - **User menu:** administrators see an "Administrator" badge; the link to the users page still appears only for them.
> - **Everything else:** translations (English and French), the development seeder, the README setup step and the tests are updated. The command tests now live in [AdminCommandsTest.php](tests/Feature/AdminCommandsTest.php).
>
> **Bug fixed along the way:** a user created in the current request, such as on their first sign-in, had `is_admin` set to `null` instead of `false`, because the database default isn't read back. The access check expects true or false, so that request crashed with a server error. [User.php](app/Models/User.php) now sets the same default on the model, and a test covers it.
>
> To try it locally, run `php artisan migrate:fresh --seed --seeder=DevelopmentSeeder` (this wipes your local database), then `php artisan user:grant-admin <you>`. Nothing is committed.
