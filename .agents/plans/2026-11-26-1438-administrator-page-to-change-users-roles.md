# Administrator page to change users' roles

<!-- plan-id: 135b6485-f720-4d4b-a76f-7ba280ed875b -->

- Date: 2026-11-26 14:38 UTC
- Agent: Claude Code
- Status: approved

## Initial request

> I want an administrator interface to change users' role.

## Discussion

**Comment on the plan:**

> [Re: "Authorization app/Providers/AppServiceProvider.php: Gate::define('manage-users', fn (User $user): bool => $user->hasRole(Role::Administrator))."] Wouldn't a Policy be better suited in this case?
>
> [Re: "Translations lang/{en,fr}/ui.php: common.auth.manage_users; a new admin_users section with title, description, search, columns.{name,email,role}, no_role, own_role, empty, role_updated. Role names reuse common.roles.*."] Use a new domain `admin.users` instead. For the table, use a `table.columns.{name,email,role}`/`table.empty` instead.

---

**Comment on the plan:**

> [Re: "Role names reuse common.roles.*."] Do you think this should be moved in the `admin.users` domain now that it exists?

## Final plan

<!-- final-plan -->

# Administrator page to change users' roles

## Context

Roles can only be changed with Artisan commands (`user:set-role`, `user:remove-role`). Administrators need a page in the application to see users and change their role. The commands stay, for the first administrator and for the server.

Assumptions (comment on the plan to change them):
- **Who:** administrators only (`hasRole(Role::Administrator)`); managers and other users get a 403.
- **Own role:** an administrator cannot change their own role, so nobody can remove the last administrator by mistake (another administrator can still demote them).
- **Scope:** list, search by name or email, paginated, and a role selector per user. No user deletion or editing of names (they come from edu-ID).

## Steps

1. **Policy** `php artisan make:policy UserPolicy --model=User` (`app/Policies/UserPolicy.php`, discovered automatically), keeping only:
   - `viewAny(User $user): bool`: the user is an administrator.
   - `updateRole(User $user, User $model): bool`: the user is an administrator and `$model` is not themselves.

2. **Page** `php artisan make:livewire pages::admin.users` (Livewire single-file page, like `pages::home`):
   - Route in `routes/web.php`: `Route::livewire('/admin/users', 'pages::admin.users')->middleware(['auth', 'can:viewAny,App\Models\User'])->name('admin.users')`. Livewire re-applies `auth` and `can` on its update requests (its persistent middleware includes `Authenticate` and `Authorize`).
   - `WithPagination`, a `#[Url]` `$search` property filtering on name and email (`wire:model.live.debounce`), 25 users per page, ordered by name.
   - `updateRole(int $userId, string $role)`: find the user, `$this->authorize('updateRole', $user)`; validate `role` as empty or a `Role` value (`Rule::enum(Role::class)`, nullable); `forceFill(['role' => ...])->save()` (the role is not fillable); confirm with a Flux toast.
   - `render()`: title and description from `ui.admin.users.*`, like the home page.
   - View: `flux:heading`, `flux:input` (search, magnifying glass icon), `flux:table` with columns name, email, role; each role cell is a `flux:select` (`wire:change`) with "No role", "Manager", "Administrator", disabled with a hint where `@cannot('updateRole', $user)` (the current user); `wire:key` per row; `flux:pagination`; an empty state when nothing matches.

3. **Layout and menu**
   - `resources/views/layouts/app.blade.php`: add `<flux:toast />`.
   - `resources/views/components/user-menu.blade.php`: an item linking to the page (`users` icon, `wire:navigate`, label `ui.admin.users.title`), shown with `@can('viewAny', App\Models\User::class)`, above sign-out.

4. **Translations** `lang/{en,fr}/ui.php`, a new `admin.users` domain:
   - `title`, `description`, `search`, `no_role`, `own_role`, `role_updated`;
   - `table.columns.{name,email,role}`, `table.empty`.
   - Role names stay in `common.roles.*`: the user menu shows the role on every page, and the admin page reuses them.

5. **Tests** `tests/Feature/AdminUsersPageTest.php` (`php artisan make:test --pest`):
   - Guests are redirected to sign-in; users without a role and managers get 403; administrators see the page (both languages via title).
   - Administrators see users with their roles; search filters by name and by email; pagination.
   - `updateRole` sets and removes a role; an invalid role is rejected and nothing changes; changing one's own role is refused; a manager calling the action directly is forbidden.
   - `HomePageTest`: the menu item appears for administrators only.

6. `composer format`, `npm run build`.

No commit unless requested.

## Verification

- `php artisan test --compact` (after `php artisan config:clear`, or with the config cache ignored)
- `php artisan route:list --name=admin`
- In a browser (user): as administrator, open the menu, go to the page, search, change a role and see the toast; as manager, `/admin/users` gives 403

## Outcome

<!-- outcome -->

> Administrators can now change users' roles from a "Users" page at `/admin/users`, linked from their account menu. All 77 tests pass and the build succeeds, but I haven't used the page in a browser.
>
> **The page:** [⚡users.blade.php](resources/views/pages/admin/⚡users.blade.php)
> - **Table:** name, email, and a role selector (No role, Manager, Administrator), sorted by name, 25 per page.
> - **Search:** filters by name or email as you type, and is kept in the URL.
> - **Changing a role:** picking a role saves it right away and shows a confirmation toast.
> - **Your own row:** it shows your role as a badge with "You cannot change your own role", so the last administrator can't be removed by mistake.
>
> **Who can do what:** [UserPolicy.php](app/Policies/UserPolicy.php)
> - **`viewAny`:** administrators only. The route requires it, and the menu item only appears for them. Managers and users without a role get a 403.
> - **`updateRole`:** an administrator, and never on their own account. The action checks it on every change, so a manager calling the action directly is refused too.
> - **Unknown role values:** they're rejected by validation, on top of the database constraint.
>
> **Translations:**
> - **New keys:** under `admin.users`, including `table.columns.*` and `table.empty`, in English and French.
> - **Reused keys:** the role names in `common.roles`.
> - **Menu item:** its label is the page title, "Users" / "Utilisateurs".
>
> **Tests:** [AdminUsersPageTest.php](tests/Feature/AdminUsersPageTest.php) covers:
> - **Access:** guests sent to sign-in; no role and managers refused; the page in both languages.
> - **Listing:** the users with their selected role; search by name and by email; the empty result; pagination.
> - **Changes:** setting and removing a role; rejecting an unknown role; refusing your own; refusing a manager.
>
> The home page test also checks that only administrators see the menu link.
>
> Your config cache from earlier is still there, so I ran the tests with it ignored. Run `php artisan config:clear` so the tests and your `.env` changes apply normally.
>
> Nothing is committed.
