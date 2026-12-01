# Workspaces: personal and shared, with approval-based invitation links

<!-- plan-id: 0391a97b-de8d-4bdc-b37b-dd8f8572f417 -->

- Date: 2026-12-01 10:24 UTC
- Agent: Claude Code
- Status: approved

## Initial request

> I want users to be parts of "spaces"/"organizations" where they will be able to create resources for their organization.
>
> Users should be able to have their own space/organization for their personal usage.

## Discussion

**Claude:**

> The codebase has no "resources" yet, so this iteration lays the groundwork: the model, membership, personal spaces, switching between them and managing members. Four product decisions shape it:

**Question:** What should the concept be called in the code and the UI?

- Organization (Recommended): `Organization` model, `/organizations/...` URLs; "Personal organization" for the user's own. Clear for institutions (schools, companies) using edu-ID.
- Space: `Space` model, `/spaces/...`; "Personal space". Lighter, less corporate wording.
- Workspace: `Workspace` model; common in SaaS tools.
- Team: `Team` model; common in Laravel starter kits (Jetstream).

**Answer:**

> I'm hesitating between spaces and workspaces.

**Question:** How should people join an organization? Users only exist after their first sign-in, and edu-ID may not release an email.

- Invitation link (Recommended): An organization manager creates a shareable, revocable link; anyone signed in who opens it joins. Works with every provider, no email sending needed.
- Add existing users: Managers add people who have already signed in, by email or name. Simple, but people must sign in once first.
- Email invitations: Managers enter an email address; the app sends a signed invitation (Mailpit locally). Needs mail setup in production.

**Answer:**

> I like the invitation link but how to limit unwanted users to access the workspace? One invitation link per user to invite?

**Question:** What roles should members have inside an organization (separate from the site-wide `is_admin`)?

- Owner + member (Recommended): Owners manage the organization (name, members, invitations, deletion); members use and create resources. Several owners allowed; the last owner cannot leave.
- All members equal: Every member can do everything, including managing members. Simplest, but anyone can remove anyone.
- Owner, admin, member: Three levels: owner (deletion, ownership), admin (members), member (resources).

**Answer:**

> Owner + member (Recommended)

**Question:** How should the app know which organization the user is working in?

- In the URL (Recommended): Pages live under `/organizations/{slug}/...`; a header switcher links between them. Works with several tabs open and shareable links.
- Stored on the user: A `current_organization_id` on the user, changed with a header switcher; URLs stay short, but all tabs share one current organization.

**Answer:**

> In the URL (Recommended)

---

**Question:** Which name should the feature use?

- Workspace (Recommended): `Workspace` model, `/workspaces/{slug}` URLs, "Personal workspace" / "Espace de travail personnel".
- Space: `Space` model, `/spaces/{slug}` URLs, "Personal space" / "Espace personnel".

**Answer:**

> Is `/` for a personal workspace really a good idea if I ever want to have a homepage or do something else?

**Question:** How should invitation links restrict who joins a workspace?

- One link per person (Recommended): Owner creates a link with a label (e.g. "For Ada"); it works once, expires after 7 days, and can be revoked. Owners see who used it and can remove members.
- Reusable link + approval: One shareable link per workspace; opening it creates a join request that an owner approves or rejects. Good for inviting many people at once.
- Both: Single-use personal links, plus an optional reusable link that requires approval.

**Answer:**

> How would the email approach work?

---

**Question:** Which name should the feature use (URLs would be `/workspaces/{slug}/...` or `/spaces/{slug}/...`, leaving `/` free)?

- Workspace (Recommended): `Workspace` model, "Personal workspace" / "Espace de travail personnel".
- Space: `Space` model, "Personal space" / "Espace personnel".

**Answer:**

> I want to use the workspace model but I'm still not conviced by the `/` for my own workspace.

**Question:** Which invitation approach for this first version?

- Single-use links (Recommended): Owner creates a labelled link, copies and shares it however they like; works once, expires after 7 days, revocable. Email sending can be added later on the same invitations.
- Email, any account: Same single-use invitation, but the app emails it to the address entered; any signed-in account can accept. Needs production mail setup.
- Email, matching account: The app emails the invitation and only an account with the same email can accept it. Strongest, but users whose edu-ID/GitHub email differs or is missing cannot join.

**Answer:**

> Invitation link with approval. The invitation link can be revoked to avoid spam.

---

**Question:** What should workspace URLs look like, including your personal workspace? (`/` stays the homepage in every option.)

- Random ID (Recommended): Every workspace, personal included, at `/workspaces/01jf3k…` (a ULID). No slug to choose, rename or collide; doesn't expose names. Links look less pretty.
- Chosen slug: `/workspaces/beescreens-lab`; the personal one gets an automatic slug from the user's name (e.g. `/workspaces/ada-lovelace`), which may expose the name and needs collision handling.
- Fixed personal alias: Shared workspaces by ID or slug, the personal one always at `/workspaces/personal` for the signed-in user. Easy to remember, but the same URL shows different content per user.

**Answer:**

> Random IDs with UUIDs. How would you manage the personal workspace?

---

**Comment on the plan:**

> [Re: "Personal workspace: created automatically, owner is its only member; no invitations, cannot be renamed, deleted or left; displayed with a translated name."] Use a fixed personal alias.
>
> [Re: "uuid('id')->primary()"] Is there a risk regarding sorting or other aspects regarding the performance?

---

**Comment on the plan:**

> [Re: "Roles inside a workspace: owner and member (several owners allowed; the last owner cannot leave or be demoted/removed). Separate from the site-wide users.is_admin."] Can the admin access to everything?

---

**Question:** Should site administrators (`users.is_admin`) have access to workspaces they are not members of?

- Shared ones, not personal (Recommended): Admins can open and manage every shared workspace (members, link, requests, deletion) for support and moderation, plus an admin "Workspaces" list. Personal workspaces stay private to their owner.
- Everything: Admins can open and manage every workspace, personal ones included (reached by UUID, since the `personal` alias always means the admin's own). Maximum support power, least privacy.
- No access: Admins only manage users; workspaces are visible to their members only. Most private; support requires being invited.

**Answer:**

> Everything

## Final plan

<!-- final-plan -->

# Workspaces: personal and shared, with approval-based invitation links

## Context

Users will create resources (media, screens, playlists… — none exist yet) that belong to a group of people. This change lays the foundation: **workspaces** with members, a **personal workspace** for every user, a way to switch between them, and joining through an **invitation link that requires an owner's approval**. Resources will later belong to a workspace.

Decisions made with the user:

- Name: **Workspace** (`Workspace` model, `/workspaces/{uuid}/...`); `/` stays the homepage.
- IDs: **UUIDs** in URLs (UUID primary key via `HasUuids`). Performance checked: Laravel's `HasUuids` generates time-ordered **UUIDv7**, MariaDB 10.11 stores them in a native 16-byte `uuid` column and compares them in time order (verified on the container), so inserts append to the InnoDB clustered index like auto-increment (no random-insert page splits as with UUIDv4) and `ORDER BY id` ≈ creation order (ties within the same millisecond are arbitrary; lists sort by name or `created_at` anyway). Cost: 16 vs 8 bytes per key in the PK and foreign-key indexes — negligible at this scale. MariaDB rejects non-UUID strings for a `uuid` column, so the route parameter gets a pattern (see Routes).
- Personal workspace URL: a **fixed alias** `/workspaces/personal` (always the signed-in user's own); shared workspaces use their UUID.
- Roles inside a workspace: **owner** and **member** (several owners allowed; the last owner cannot leave or be demoted/removed).
- **Site administrators** (`users.is_admin`) can open and manage **every** workspace, personal ones included, with the powers of an owner. Structural rules still apply to them (a personal workspace cannot be renamed, deleted or opened to invitations; the last owner cannot be removed). They find workspaces through a new admin "Workspaces" list.
- Current workspace: **in the URL**.
- Joining: one **reusable invitation link per workspace**; opening it lets a signed-in user **request** to join; an owner **approves or rejects**. Owners can **revoke** (disable) or **regenerate** the link to stop spam.
- Personal workspace: created automatically, owner is its only member; no invitations, cannot be renamed, deleted or left; displayed with a translated name.

## Data model (new migration `create_workspaces_tables`, via `php artisan make:migration`)

- `workspaces`: `uuid('id')->primary()`, `string('name')->nullable()` (null for personal), `foreignId('personal_user_id')->nullable()->unique()->constrained('users')->cascadeOnDelete()`, `string('invitation_token', 64)->nullable()->unique()`, timestamps.
- `workspace_user` (memberships): `foreignUuid('workspace_id')->constrained()->cascadeOnDelete()`, `foreignId('user_id')->constrained()->cascadeOnDelete()`, `enum('role', ['owner', 'member'])`, timestamps, `primary(['workspace_id', 'user_id'])`.
- `workspace_join_requests`: `id`, `foreignUuid('workspace_id')…cascadeOnDelete()`, `foreignId('user_id')…cascadeOnDelete()`, timestamps, `unique(['workspace_id', 'user_id'])`. Approving creates a membership and deletes the request; rejecting deletes it.

## Code

1. **Enum** `app/Enums/WorkspaceRole.php`: `Owner = 'owner'`, `Member = 'member'`.
2. **Models** (`php artisan make:model … --factory`):
   - `app/Models/Workspace.php`: `HasUuids`; `#[Fillable(['name'])]`; relations `members()` (belongsToMany User via `Membership` pivot, `withPivot('role')->withTimestamps()`), `owners()`, `joinRequests()` (hasMany), `personalUser()`; `isPersonal(): bool`; `displayName(): string` (translated "Personal workspace" when personal); `hasOwner(User)`, `hasMember(User)`; `enableInvitationLink()` / `disableInvitationLink()` (`Str::random(40)` / null); `ownerCount()` helper for last-owner checks. **Personal alias**: `getRouteKey()` returns `'personal'` only for the signed-in user's **own** personal workspace (so their links are `/workspaces/personal`) and the UUID otherwise (so an administrator's links to someone else's personal workspace use its UUID). `resolveRouteBinding($value)` resolves `'personal'` to the signed-in user's `personalWorkspace`, otherwise finds by UUID; the policy then decides access.
   - `app/Models/Membership.php`: custom `Pivot` casting `role` to `WorkspaceRole`.
   - `app/Models/WorkspaceJoinRequest.php`: belongsTo workspace and user.
   - `app/Models/User.php`: `workspaces()` (belongsToMany via `Membership`), `personalWorkspace()` (hasOne on `personal_user_id`), `ensurePersonalWorkspace(): Workspace` (idempotent, in a transaction: create workspace with `personal_user_id`, attach user as owner).
3. **Sign-in**: `EduIdController::callback` and `GitHubController::callback` call `$user->ensurePersonalWorkspace()` after `updateOrCreate` (covers new and existing users).
4. **Factories**: `WorkspaceFactory` (name, `withInvitationLink()` state, `withOwner(User)` / `withMember(User)` helpers via `hasAttached`); `UserFactory` gets `afterCreating(fn (User $user) => $user->ensurePersonalWorkspace())` so test and seed users have one like real users.
5. **Policy** `app/Policies/WorkspacePolicy.php` (auto-discovered), where "manager" means *owner of the workspace or site administrator*: `viewAny` (site administrator — admin list), `view` (member or site administrator), `update` (manager, not personal — rename, link, requests, members), `delete` (manager, not personal), `leave` (member, not personal, not last owner), `requestToJoin` (link enabled, not personal, not a member, no pending request). No blanket `before()` for administrators, so the structural rules keep applying to them.
6. **Routes** (`routes/web.php`, `auth` group). In `AppServiceProvider::boot`, `Route::pattern('workspace', 'personal|[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}')` so other values 404 before reaching MariaDB.
   - `Route::livewire('/workspaces', 'pages::workspaces.index')->name('workspaces.index')` — list my workspaces (personal first), create a workspace (name) → creator becomes owner, redirect to it.
   - `Route::livewire('/workspaces/{workspace}', 'pages::workspaces.show')->can('view', 'workspace')->name('workspaces.show')` — workspace home (placeholder for future resources: name, members count, "Settings" link for owners).
   - `Route::livewire('/workspaces/{workspace}/settings', 'pages::workspaces.settings')->can('view', 'workspace')->name('workspaces.settings')` — sections: **General** (rename; owners; hidden for personal), **Invitation link** (enable / copy / regenerate / disable), **Join requests** (approve / reject), **Members** (list with role; owners can promote/demote/remove; last-owner protection), **Danger zone** (leave for non-personal; delete for owners with confirmation modal). Each action re-authorizes in the Livewire method.
   - `Route::livewire('/join/{token}', 'pages::workspaces.join')->name('workspaces.join')` — shows the workspace name and "Request to join"; states: already a member (link to it), request pending, link invalid/disabled → 404. Guests are sent to sign in and come back (`intended`).
   - `Route::livewire('/admin/workspaces', 'pages::admin.workspaces')->middleware('can:viewAny,'.Workspace::class)->name('admin.workspaces')` — all workspaces (search by name or member name/email; columns: name or "Personal — {owner}", members count, created), linking to `workspaces.show`. Linked from the user menu next to "Users" for administrators.
   - On workspace pages, an administrator who is not a member sees a callout "You are viewing this workspace as a site administrator."
7. **Header**: `resources/views/components/workspace-switcher.blade.php` (in `layouts/app.blade.php`, signed-in only): `flux:dropdown` listing the user's workspaces (personal first) linking to `workspaces.show`, the current one highlighted when the route has a `{workspace}`, plus "All workspaces". Add "Workspaces" to the user menu too.
8. **Translations** `lang/{en,fr}/ui.php`: new `workspaces` group (`personal` "Personal workspace" / "Espace de travail personnel", index/show/settings/join titles, labels, toasts, errors), following the nested `label`/`options` style.
9. **Seeder** `DevelopmentSeeder`: a few shared workspaces with owners/members and a pending join request (users already get personal workspaces from the factory).

Load the `livewire-development`, `fluxui-development` and `laravel-best-practices` skills before writing; use `search-docs` for `HasUuids`, custom pivots and Flux dropdown/modal.

## Tests (Pest, feature)

- `WorkspaceRoutingTest`: `/workspaces/personal` shows my own personal workspace (another user sees theirs, never mine); links to a personal workspace use the alias; shared workspaces use their UUID; a malformed ID 404s without a database error; another user's personal workspace UUID is forbidden.
- `AdminWorkspacesTest`: only administrators open `/admin/workspaces`; it lists every workspace (personal ones with their owner); search works; an administrator can open and manage any shared workspace and open someone's personal workspace by UUID (with the callout), but still cannot rename/delete a personal workspace or remove a last owner.
- `WorkspaceModelTest`: UUID keys; `ensurePersonalWorkspace` creates exactly one and is idempotent; personal display name is translated; deleting a user deletes their personal workspace and memberships.
- Sign-in tests (edu-ID, GitHub): first sign-in creates the personal workspace; an existing user without one gets it on sign-in.
- `WorkspacesIndexTest`: lists only my workspaces; creating one makes me owner; validation (name required, max 255).
- `WorkspaceShowTest`: members can open; non-members 403; guests → login.
- `WorkspaceSettingsTest`: rename (owner only, not personal); invitation link enable/regenerate (old token stops working)/disable; approve and reject requests; promote/demote/remove members; last owner cannot leave, be demoted or removed; members cannot manage (403 on actions); delete workspace (owner, not personal); members can leave.
- `WorkspaceJoinTest`: guest redirected to sign in then back; request created once; already-member and pending states; disabled/regenerated/unknown token → 404; personal workspaces never joinable.
- `WorkspaceSwitcherTest`: header lists my workspaces only.
- `DevelopmentSeederTest`: shared workspaces and a join request exist.

## Verification

- `php artisan migrate:fresh --seed --seeder=DevelopmentSeeder`; check tables with Boost `database-schema`.
- `php artisan test --compact` (full suite on MariaDB `testing`); `vendor/bin/pint --dirty --format agent`.
- Manual: sign in → personal workspace in the switcher; create a workspace; enable the invitation link; open it as another user (edu-ID vs GitHub account) → request; approve as owner; switch workspaces; revoke the link and check it 404s.

## Outcome

<!-- outcome -->

> Workspaces are built: personal and shared workspaces, joining through an approval link, and full access for site administrators. The full suite passes (136 tests: 49 new, plus 87 existing that still pass), and Pint is clean for PHP and Blade. I haven't clicked through the pages in a browser. `php artisan migrate` reported "Nothing to migrate", so your development database already has the new tables. Nothing is committed.
>
> **How it works**
> - **Personal workspace:** every user has one, created on any sign-in (edu-ID or GitHub), so people who signed in before this change get theirs next time. Its owner reaches it at `/workspaces/personal`. It shows as "Personal workspace" / "Espace de travail personnel", and it can't be shared, renamed, left or deleted.
> - **Shared workspaces:** any user can create one at `/workspaces` and becomes its owner. Each workspace lives at `/workspaces/{uuid}`; an invalid or unknown ID gives a 404.
> - **Settings page:** owners rename the workspace and manage its invitation link (enable, regenerate, disable). They also approve or reject join requests, change roles between owner and member, remove members and delete the workspace. Members can leave. The last owner can't be demoted, removed or leave.
> - **Joining:** `/join/{token}` lets a signed-in user ask to join; people who aren't signed in are sent to sign in and brought back. Regenerating or disabling the link kills the old one immediately, even for a page that's already open.
> - **Site administrators:** a new admin page, "Workspaces", lists every workspace, searchable by workspace name or a member's name or email. Administrators can open and manage any workspace, with a banner saying they're viewing it as an administrator. The personal-workspace and last-owner rules still apply to them.
> - **Navigation:** a workspace switcher in the header lists your workspaces, personal first. The user menu links to Workspaces, and to the admin Workspaces page for administrators.
>
> **Changes from the plan**
> - **No URL pattern on the workspace ID:** Laravel's UUID support already returns a 404 for a malformed ID before it reaches MariaDB, and a test covers it.
> - **Pivot table name:** Laravel's default name for the membership table didn't match the migration's `workspace_user`, so both relations now name it explicitly.
> - **Delete and leave confirmations:** each only renders when that action is allowed.
>
> The main new pieces are [Workspace.php](app/Models/Workspace.php), [WorkspacePolicy.php](app/Policies/WorkspacePolicy.php), the pages in [resources/views/pages/workspaces/](resources/views/pages/workspaces/) and the [migration](database/migrations/2026_12_01_104651_create_workspaces_tables.php).
>
> To get the sample shared workspaces and join requests locally, run `php artisan migrate:fresh --seed --seeder=DevelopmentSeeder` (this wipes your local database). Future resources can be attached to a workspace through a `workspace_id` foreign key.
