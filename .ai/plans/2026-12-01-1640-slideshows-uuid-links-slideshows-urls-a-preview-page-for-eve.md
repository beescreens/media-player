# Slideshows: UUID links, `/slideshows` URLs, a preview page for everyone, key ...

<!-- plan-id: 16472b00-1432-468d-b342-f2c7bdb4622f -->

- Date: 2026-12-01 16:40 UTC
- Agent: Claude Code
- Status: approved

## Initial request

> Improve the slideshows:
>
> - Use the UUID of the slideshow instead of a dedicated token.
> - View the slideshows under `/slideshows`.
> - Preview the slideshow under `/slideshows/{uuid}`.
> - Play the slideshow with the link `/slideshows/{uuid}/play`.
> - Add key controls to the slideshow.

## Discussion

**Question:** With the UUID in the link, the ID itself becomes the secret for "Anyone with the link" slideshows. Today's IDs are time-ordered UUIDv7: only about 74 of their bits are random and the rest encode the creation time, so they are easier to guess than the current 40-character token. How should we handle that?

- Random UUIDv4 for slideshows (Recommended): Slideshows get fully random UUIDs (122 random bits, hard to guess); workspaces keep UUIDv7. The only cost is that slideshow rows are no longer stored in creation order, which is negligible at this scale. A leaked link can no longer be revoked except by switching the slideshow to private.
- Keep UUIDv7: Simplest, consistent with workspaces. Still far beyond brute force online, but partly predictable from the creation time; not designed to be a secret.

**Answer:**

> Random UUIDv4 for slideshows (Recommended)

**Question:** What should /slideshows show?

- Mine, then public ones (Recommended): Signed in: the slideshows of all my workspaces (with their workspace), then the public slideshows of others. Guests: only the public slideshows. Creating still starts from a workspace.
- Public ones only: Keep the current page (public slideshows for everyone); your own slideshows stay on each workspace's page.
- Mine only: /slideshows lists the slideshows of my workspaces (sign-in required); the public list moves elsewhere or is dropped.

**Answer:**

> Mine, then public ones (Recommended)

**Question:** What should the slideshow page /slideshows/{uuid} be?

- One page for everyone (Recommended): Anyone allowed to play it sees a preview: name, description, slides, duration and a Play button. Members of its workspace also see Edit, Delete and the share link. The edit steps move to /slideshows/{uuid}/edit, /edit/media and /edit/order; the workspace URLs for slideshows go away.
- Members only: /slideshows/{uuid} is the current management page, just moved out of the workspace URL; people outside the workspace only get the player.

**Answer:**

> One page for everyone (Recommended)

---

**Comment on the plan:**

> [Re: "The slideshow's UUID is the link (no more share_token). Slideshows switch to random UUIDv4 (122 random bits) so the ID is a safe secret for "Anyone with the link"; workspaces keep UUIDv7. A leaked link is "revoked" by making the slideshow private."] Make the workspaces use UUIDv4 as well. In the future, we will want to be able to share public workspaces.
>
> [Re: "The edit steps move to /slideshows/{uuid}/edit, /edit/media, /edit/order; creating still starts from a workspace (/workspaces/{workspace}/slideshows/create)."] Follow the same page structure as the workspace settings page.

---

**Question:** Should the slideshow's edit pages follow the workspace settings layout (breadcrumbs, a title like "Settings of Welcome screens", a side navigation General / Media / Order, the content on the right), at /slideshows/{uuid}/settings, /settings/media and /settings/order? And what happens to the creation wizard?

- Settings for editing, wizard for creating (Recommended): Editing an existing slideshow uses the settings layout, with free navigation and no Back/Next. Creating keeps the guided 3 steps: the same pages, but shown with the step indicator and Back/Next while a new slideshow is being set up (the wizard pages pass ?wizard=1 along).
- Settings layout for both: No wizard any more: "New slideshow" asks for the general information, then opens the slideshow's settings on Media; the side navigation guides you to Order. Simpler, but less guided.

**Answer:**

> Settings for editing, wizard for creating (Recommended)

## Final plan

<!-- final-plan -->

# Slideshows: UUID links, `/slideshows` URLs, a preview page for everyone, key controls

## Context

Slideshows work (wizard, player, private / link / public), but their URLs are scattered: management lives under `/workspaces/{workspace}/slideshows/{id}`, the player under `/play/{share_token}` with a separate secret token, and `/slideshows` only lists public ones. The user wants one simple scheme based on the slideshow's UUID, and keyboard control of the player.

Decisions made with the user:

- **The slideshow's UUID is the link** (no more `share_token`). Slideshows **and workspaces** switch to **random UUIDv4** (122 random bits) so IDs are safe secrets for "Anyone with the link" — workspaces too, since public workspaces may be shared later. A leaked link is "revoked" by making the slideshow private.
- **`/slideshows`** — signed in: the slideshows of all my workspaces first, then the public slideshows of others; guests: the public ones only.
- **`/slideshows/{uuid}`** — one preview page for everyone allowed to play it (name, description, slides, total duration, Play). Members of its workspace (and site administrators) also get Edit, Delete and the share link.
- **`/slideshows/{uuid}/play`** — the player.
- **Editing follows the workspace settings layout**: `/slideshows/{uuid}/settings` (General), `/settings/media`, `/settings/order` — breadcrumbs, title "Settings of {name}", side navigation General / Media / Order, content on the right, free navigation.
- **Creating keeps the guided 3-step wizard**: `/workspaces/{workspace}/slideshows/create` (General), then the same Media and Order pages shown in **wizard mode** (`?wizard=1`): step indicator and Back / Next / Finish instead of the side navigation.

## Changes

1. **Model & migration**
   - `Slideshow` and `Workspace`: replace `HasUuids` with Laravel's `HasVersion4Uuids` (`Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids`, same route-binding behaviour: malformed IDs 404; the `uuid` columns are unchanged, existing v7 IDs stay valid); remove the slideshow's `share_token` creation hook and its docblock mention.
   - Edit `database/migrations/2026_12_01_154624_create_slideshows_tables.php` in place (unreleased): drop the `share_token` column. Locally: `php artisan migrate:rollback --step=1 && php artisan migrate` — this recreates only the slideshow tables (asks first: local slideshows are lost).
   - `SlideshowFactory`: drop `share_token`.
2. **Routes** (`routes/web.php`) — replace the slideshow routes:
   - Public (no `auth`): `/slideshows` → `pages::slideshows.index` (`slideshows.index`, replaces `slideshows.public`); `/slideshows/{slideshow}` → `pages::slideshows.show` (`slideshows.show`); `/slideshows/{slideshow}/play` → `pages::slideshows.play` (`slideshows.play`); `/slideshows/{slideshow}/slides/{slide}` → `SlideMediaController` (`slideshows.media`, `scopeBindings`).
   - `auth` + `can:update,slideshow`: `/slideshows/{slideshow}/settings` (`slideshows.settings`), `/settings/media` (`slideshows.settings.media`), `/settings/order` (`slideshows.settings.order`).
   - Unchanged: `/workspaces/{workspace}/slideshows/create`.
   - Remove the `/workspaces/{workspace}/slideshows/{slideshow}/…` and `/play/{share_token}` routes.
3. **Shared access rule** for the preview and the player: a small trait or helper used in both `mount()`s — allowed by `SlideshowPolicy::play` → show; guest → remember the URL and redirect to sign in; otherwise 403 (moves the logic now in `⚡play.blade.php`).
4. **Pages**
   - `pages/slideshows/⚡index.blade.php` (replaces `⚡public.blade.php`): section "My slideshows" (signed in; all workspaces the user belongs to, each card showing its workspace name, link to the preview) and section "Public slideshows" (public, with slides, not in my workspaces, paginated; personal workspaces unnamed as today). Reuses `x-slideshow-card`. Header link renamed "Slideshows" → `slideshows.index`.
   - `pages/slideshows/⚡show.blade.php`: no `workspace` parameter (use `$slideshow->workspace`); access via the shared rule; breadcrumbs — managers: Workspaces › {workspace} › {slideshow} (existing `x-workspace-breadcrumbs`, admin trail included); others: Slideshows › {slideshow}; Edit / Delete / share link only `@can('update')`; admin notice only for managers. Delete redirects to the workspace page.
   - Settings pages (move `edit/⚡general|media|order` to `settings/…`): drop the `workspace` property/route parameter (take it from the slideshow); a `#[Url] public bool $wizard = false` property chooses the frame:
     - **settings mode** — new `x-slideshow-settings` component modelled on `x-workspace-settings` (`resources/views/components/workspace-settings.blade.php`): admin notice, breadcrumbs Workspaces › {workspace} › {slideshow} › Settings (› Media / Order), heading "Settings of {name}", `flux:navlist` General / Media / Order (icons), content on the right. General has a Save button; Media and Order save as they change (as today) with no Back/Next.
     - **wizard mode** — the existing `x-slideshow-wizard` (step indicator, Back / Next / Finish), its links keeping `?wizard=1`; Finish opens the preview.
   - `⚡create` redirects to `slideshows.settings.media` with `wizard=1`.
   - The preview's Edit button opens `slideshows.settings`.
   - `pages/workspaces/⚡show.blade.php`: cards link to `slideshows.show`.
   - `Slide::url()`, `playerSlides()` and the share link use the new routes.
5. **Key controls** (player, `resources/js/slideshow-player.js` + `⚡play.blade.php`):
   - **→ / PageDown / N**: next slide; **← / PageUp / P**: previous slide (PageUp/PageDown make presentation clickers work);
   - **Space / K**: pause / resume; **F**: full screen (Esc leaves it, natively);
   - **Home / End**: first / last slide; **?** (or **H**): show / hide a small overlay listing the keys.
   - Going to a slide by hand restarts its own duration; while paused, moving shows the slide and stays paused.
   - On-screen controls gain Previous / Next buttons next to Pause and Full screen, and a "?" button for the key overlay; any key or mouse move reveals them for 3 s.
   - Translations for the button labels and the overlay (`ui.slideshows.player.*`, EN/FR).
6. **Translations** (`lang/{en,fr}/ui.php`): `slideshows.index` (title "Slideshows", "My slideshows", "Public slideshows", empty texts), remove the now-unused `slideshows.public` keys, player key labels.

## Tests (update + add)

- Update every test using the old routes/parameters (`SlideshowWizardTest`, `SlideshowManagementTest`, `SlideshowPlaybackTest`, `PublicSlideshowsTest` → renamed `SlideshowsIndexTest`, `DevelopmentSeederTest`).
- New/changed:
  - slideshow IDs are UUIDv4; `/slideshows/not-a-uuid` 404s; the play and preview URLs are `/slideshows/{id}` and `/slideshows/{id}/play`.
  - Preview: members see Edit/Delete/link; a guest sees a link/public slideshow's preview without them; private → guest redirected to sign in, outsider 403.
  - Index: signed-in user sees their slideshows (with workspace) then others' public ones (not their own twice); guest sees only public ones; private/link of others never listed.
  - Settings routes: outsider 403, guest → sign in; old `/workspaces/.../slideshows/{id}` URLs no longer exist.
  - Settings mode shows the side navigation (no step indicator, no Back/Next); `?wizard=1` shows the steps and Back/Next/Finish, and its links keep `wizard=1`; creating lands on Media in wizard mode.
  - New workspaces get UUIDv4 IDs (`WorkspaceModelTest`).
  - Player page contains the key-help overlay text (keys themselves are JS, checked manually).

## Verification

- `php artisan migrate:rollback --step=1 && php artisan migrate` (after confirming), then `php artisan test --compact`, `composer format-check`, `npm run format-check`, `npm run build`.
- Manual: `/slideshows` signed in and in a private window; open a preview, play it; try every key (→ ← Space F Home End ?) and a presentation clicker if available.

## Outcome

<!-- outcome -->

> All three changes are in: slideshows use their UUID in links, live under `/slideshows`, and the player has keyboard controls. The full suite passes (218 tests), both CI format checks pass, and the build succeeds. I haven't tried any of it in a browser, and the key controls only run in the browser, so they are untested.
>
> **Your local database needs a step before you try this.** It still has the old `share_token` column. Since the code no longer fills it, creating a slideshow locally will fail until the column is removed. The fix is:
>
> ```
> php artisan migrate:rollback --step=1 && php artisan migrate
> ```
>
> That recreates only the slideshow tables, so it deletes your local slideshow and its 16 slides. I didn't run it for that reason: tell me if I should, or run it yourself. The tests use their own database and aren't affected.
>
> **Links and IDs**
> - Slideshows and workspaces now get fully random UUIDv4 IDs, so a link can be shared without being guessable. Existing IDs keep working.
> - The separate share token is gone.
> - Each slideshow URL is built from its ID:
>   - `/slideshows/{id}` is the slideshow's page;
>   - `/slideshows/{id}/play` is the player;
>   - `/slideshows/{id}/settings` (and `/settings/media`, `/settings/order`) is for editing.
>
> **`/slideshows`**
> - Signed in, you see "My slideshows" (from all your workspaces, each with its workspace name), then other people's public slideshows. Guests see only the public ones.
> - The header link is now "Slideshows".
>
> **Slideshow page `/slideshows/{id}`**
> - Anyone allowed to play the slideshow sees its name, description, slides, total duration and a Play button. A guest opening a private one is asked to sign in, then brought back.
> - Members of its workspace and site admins also get Settings, Delete, and two copyable links: one to this page and one straight to the player, which suits a screen.
>
> **Editing**
> - Editing an existing slideshow uses the same layout as the workspace settings: General, Media and Order in a side navigation.
> - Creating still walks through the three steps. The Media and Order pages show the step indicator and Back / Next / Finish when opened with `?wizard=1`.
>
> **Key controls in the player**
>
> | Keys | Action |
> |---|---|
> | → or Page Down or N | Next slide |
> | ← or Page Up or P | Previous slide |
> | Space or K | Pause or play |
> | F | Full screen |
> | Home / End | First / last slide |
> | ? or H | Show or hide the list of shortcuts |
>
> - Page Up / Page Down are what presentation clickers send, so a clicker should work.
> - Going to a slide by hand restarts its duration. While paused, the new slide shows but stays paused.
> - On screen, Previous and Next buttons sit next to Pause, along with Full screen and a "?" button that opens the shortcuts list. The buttons reappear on any key press or mouse move.
>
> **Two files outside the slideshow work changed**
> - **`theme-switcher.blade.php`:** Pint's Blade check, which CI runs, flagged the multi-line attributes from your latest commit and put them back on one line. I tried to restore your version, but that command was blocked. Your committed version would fail CI's Pint check; revert my change if the multi-line layout was intentional.
> - **`.prettierignore`** now ignores the whole `storage/` folder. Prettier was flagging temporary upload files from your own testing.
>
> Nothing is committed.
