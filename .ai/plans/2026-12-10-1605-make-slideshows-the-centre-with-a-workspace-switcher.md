# Make slideshows the centre, with a workspace switcher

<!-- plan-id: 32a1fe00-0176-48ff-bd0e-bf78c5857773 -->

- Date: 2026-12-10 16:05 UTC
- Agent: Claude Code
- Status: approved

## Initial request

> I want to improve the workspace management/placement.
>
> Today, when a user accesses the first page, the workspace is the center of the attention.
>
> I want to improve that so the slideshows are really the center of the project.
>
> Users should be able to switch or create new workspaces.

## Discussion

**Claude:**

> I now understand the current setup. Three choices would change the design, so I need your call on them.

**Question:** When someone switches workspace, what should the main slideshows page show?

- One workspace at a time (Recommended): The app always has a current workspace, remembered between visits. The page lists only its slideshows, and "New slideshow" creates in it.
- All slideshows, with a filter: The page lists slideshows from all your workspaces together. Choosing a workspace only narrows the list; "New slideshow" must ask which workspace when none is chosen.

**Answer:**

> One workspace at a time (Recommended)

**Question:** The address "/" is still the demo page ("Show message"), and people land there after signing in. What should it become?

- Your slideshows; public ones for guests (Recommended): Signed-in people land directly on their slideshows. Guests see the public slideshows and a sign-in button. The demo content is removed.
- Your slideshows; welcome page for guests: Signed-in people land on their slideshows. Guests see a short introduction to the project with a sign-in button and a link to the public slideshows.
- Keep it as a separate page: The home page stays as it is and only the navigation changes.

**Answer:**

> Keep it as a separate page

**Question:** What should happen to the separate "Workspaces" page (the card list at /workspaces)?

- Remove it (Recommended): The switcher lists your workspaces and offers "Create a workspace"; settings open from the current workspace. The old address redirects to your slideshows.
- Keep it, out of the main navigation: It becomes a "Manage workspaces" page reached from the bottom of the switcher. Useful for people with many workspaces, as it has a search, roles and counts.

**Answer:**

> Keep it, out of the main navigation

---

**Comment on the plan:**

> [Re: "Signed in:  BeeScreens  [Campus Screens v]  Slideshows  Public slideshows        (AL)"] What do you think of moving the workspace to the right of the nav bar so it's not in the way of the slideshows?
>
> [Re: "Migration: nullable users.current_workspace_id (foreignUuid, constrained to workspaces, nullOnDelete). Not fillable. In the database rather than a cookie, so it follows the user across devices."] You can edit the migrations in-place as the app was not deployed yet.
>
> Merge the last two migrations as well.
>
> [Re: "New middleware RememberCurrentWorkspace: takes the workspace from the route's workspace, or from its slideshow, and calls switchToWorkspace(). Applied to the /workspaces/{workspace}…, slideshow page and slideshow settings routes in routes/web.php, not to the player, media or upload routes. Site administrators visiting a workspace they don't belong to keep their own current workspace."] I think the middleware is the right approach, but why wouldn't the local storage be used in this context?
>
> I still think the middleware is the right choice.

## Final plan

<!-- final-plan -->

# Make slideshows the centre, with a workspace switcher

## Context

Today "Workspaces" is the first navigation item, and reaching a slideshow means going through a list of workspace cards, then a page titled after the workspace. The slideshows should be the main thing; the workspace should only be the context you work in, which you can switch or create from anywhere.

Decisions made with the user:
- **One workspace at a time**: there is always a current workspace, remembered between visits.
- **The home page (`/`) stays as it is**, demo content and sign-in redirect included; only the navigation changes.
- **The Workspaces page stays**, out of the main navigation, reached from the switcher.

## Result

```
Signed in:  BeeScreens  Slideshows  Public slideshows     [Campus Screens v] (theme) (lang) (AL)
                                                           | Personal workspace
                                                           | ✓ Campus Screens
                                                           | Library Displays
                                                           |------------------
                                                           | + Create a workspace
                                                           | Manage workspaces

            Slideshows                                          [Settings] [+ New slideshow]
            Campus Screens · 6 members
            [Search slideshows]
            (slideshow cards)

Guest:      BeeScreens  Public slideshows                              (theme) (lang) Sign in
```

- **The switcher sits on the right**, first in the group with the theme, language and account menus. I agree with moving it: the slideshows then come first on the left, and the workspace joins the other "who and where am I" controls. The workspace stays visible where it matters, under the "Slideshows" heading.
- **Slideshows** opens the current workspace's page, `/workspaces/{workspace}`. The URL stays explicit, so links can be shared and two tabs can show two workspaces.
- **Public slideshows** is `/slideshows`, now only the public ones, for everyone.
- Opening a workspace, or a slideshow belonging to one of your workspaces, makes that workspace current, so the switcher always matches the page.

## Changes

### 1. Remember the current workspace
- Nullable `users.current_workspace_id` (`foreignUuid`, constrained to `workspaces`, `nullOnDelete`), not fillable.
- **Why not local storage?** Only JavaScript can read it. The server, including the middleware, never receives it, yet the server is what renders the switcher and the "Slideshows" link. The page would first show the wrong workspace, then correct itself. A cookie would work, but is per browser: the database column also follows the user to another device, and is cleared automatically when the workspace is deleted.
- `app/Models/User.php`:
  - `currentWorkspace(): Workspace`: looks the stored ID up **through `workspaces()`**, so a workspace the user left or was removed from is never returned; falls back to `ensurePersonalWorkspace()`.
  - `switchToWorkspace(Workspace $workspace): void`: stores it only if the user is a member and it changed.
- `app/Models/Workspace.php`: a `personalFirst` scope, extracted from the ordering in `workspaces/⚡index`, shared with the switcher.
- New middleware `RememberCurrentWorkspace`: takes the workspace from the route's `workspace`, or from its `slideshow`, and calls `switchToWorkspace()`. Applied to the `/workspaces/{workspace}…`, slideshow page and slideshow settings routes in `routes/web.php`, **not** to the player, media or upload routes. Site administrators visiting a workspace they don't belong to keep their own current workspace.

### 2. Migrations, edited in place
- `create_workspaces_tables`: adds `users.current_workspace_id` at the end, once `workspaces` exists (the two tables refer to each other, so it can't go in the users migration). `down()` removes that column first.
- `create_slideshows_tables`: gets the `shuffle` column after `transition`; `add_shuffle_to_slideshows_table` is deleted.
- **Your local database:** Laravel won't rerun edited migrations, and `migrate:fresh` would erase your account, workspaces and slideshows. I will not run it. Instead I add the one missing column and its foreign key to your local database with a one-off command, and remove the leftover `add_shuffle…` row from the `migrations` table. The result matches a fresh install with your data kept. If you would rather start clean, run `php artisan migrate:fresh --seed --seeder=DevelopmentSeeder` yourself instead. Any other developer needs one of the two.

### 3. Workspace switcher and creation
- New `resources/views/components/workspace-switcher.blade.php`, a `flux:dropdown` like `user-menu`: button with the current name (truncated), then the user's workspaces as links (check mark on the current one, scrolls when long), "Create a workspace" and "Manage workspaces". Switching is a plain `wire:navigate` link, so the existing unsaved-changes warning still applies.
- New Livewire component `resources/views/components/⚡create-workspace.blade.php`: the creation modal (`<x-modal name="create-workspace">`), validation, duplicate-name warning and `create()`, **moved** from `workspaces/⚡index`. Included once in the layout for signed-in users; the Workspaces page's button opens the same modal. After creation it opens the new, empty workspace, ready for a first slideshow.

### 4. Navigation and pages
- `layouts/app.blade.php`: Slideshows (signed in) and Public slideshows on the left; the switcher on the right, before the theme, language and account menus; "Workspaces" removed. On small screens the nav items and the switcher show only their icon (with an `aria-label`) so the header fits.
- `pages/workspaces/⚡show.blade.php`: heading becomes "Slideshows", with the workspace name and member count underneath; "New slideshow" moves next to Settings as the main action; add a search on name and description (`#[Url]`), with the matching query extracted from `slideshows/⚡index` to a `Slideshow` scope. The pending-request badge stays on Settings.
- `pages/slideshows/⚡index.blade.php`: remove the "My slideshows" section; title and description become those of public slideshows. The user's own public slideshows are now listed there too, like everyone's.
- `components/workspace-breadcrumbs.blade.php`: for members, the trail starts at the workspace ("Campus Screens > Welcome screens") instead of "Workspaces", and is hidden on the Slideshows page itself. Unchanged for administrators who are not members.
- `pages/slideshows/⚡show.blade.php`: the breadcrumb for other visitors reads "Public slideshows".
- `pages/workspaces/⚡index.blade.php`: titled "Manage workspaces"; otherwise unchanged, minus the moved form. Leaving or deleting a workspace still returns here.
- `lang/en/ui.php` and `lang/fr/ui.php`: new keys in both, unused ones removed.

## Consequence to note

There is no longer one list or search covering all your workspaces together. That follows from showing one workspace at a time; the search covers the current one.

## Tests

New (Pest, `php artisan make:test --pest`), in `WorkspaceSwitcherTest`:
- defaults to the personal workspace; opening a workspace or one of its slideshows makes it current, and it is still current on other pages;
- a workspace you left, were removed from, or that was deleted falls back to the personal one;
- an administrator visiting someone else's workspace, or anyone viewing another workspace's public slideshow, keeps their own current workspace;
- the switcher lists only my workspaces, and is absent for guests.

Updated because the behaviour changes on purpose:
- creation tests in `WorkspacesIndexTest` target `create-workspace`;
- header test in `WorkspaceRoutingTest`; breadcrumb tests in `WorkspaceSettingsTest` and `AdminWorkspacesTest`;
- `SlideshowsIndexTest`: the "my slideshows come first" test is replaced by one checking that only public slideshows are listed; the search test splits between the public page and the workspace page.

## Verification

1. Update the local database as described above; check `migrate:status` and compare the schema with the testing database, which the tests rebuild from the edited migrations. Existing users start on their personal workspace.
2. Affected tests, then the full suite with `php artisan test --compact`; `vendor/bin/pint --dirty --format agent`; `npm run build`.
3. In the browser, by the user (no browser available here): switch workspace, create one from the switcher, go home and back to check it is remembered, open a slideshow from another workspace, try a narrow window, both languages, and signed out.

## Outcome

<!-- outcome -->

> Slideshows now come first, and you can switch or create workspaces from any page that has the header. All 263 tests pass, but I couldn't check how it looks in a real browser. Nothing is committed yet.
>
> ## What changed
> - **Navigation:** the left side has **Slideshows** (your current workspace) and **Public slideshows**. Guests only see the public one.
> - **Workspace switcher:** it's on the right, before the theme, language and account menus. It lists your workspaces, with your personal one first, then "Create a workspace" and "Manage workspaces".
> - **Current workspace:** it's remembered between visits and devices. Opening a workspace, or a slideshow in one of yours, makes it the current one. If you lose access to it, you go back to your personal workspace.
> - **Slideshows page:** it's now titled "Slideshows", with the workspace name underneath. It has a search, and "New slideshow" is the main button.
> - **Breadcrumbs:** they start at the workspace, for example "Campus Screens > Welcome screens".
>
> As planned, the home page is unchanged, so people still land on the demo page after signing in. There is also no longer a single list or search across all your workspaces.
>
> ## Database
> The last two migrations are merged, and the workspaces migration is edited in place. I updated your local database by hand and all your data is still there; its tables now match a fresh install. Any other developer needs to run `php artisan migrate:fresh --seed --seeder=DevelopmentSeeder`, which erases their local data.
>
> ## To check in your browser
> 1. Switch workspace, go to the home page, then click **Slideshows**: you should be back in the same workspace.
> 2. Create a workspace from the switcher: the window should open over the page, then take you to the new workspace.
> 3. Try a phone-sized window. The navigation and switcher shrink to icons there, but **the header may still be slightly too wide**. This is what I'm least sure about.
