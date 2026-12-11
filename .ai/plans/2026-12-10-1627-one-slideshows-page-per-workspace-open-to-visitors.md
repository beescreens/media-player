# One "Slideshows" page, with public slideshows per workspace

<!-- plan-id: 98c29303-d745-4d83-a4d1-fefc0d7c87d6 -->

- Date: 2026-12-10 16:27 UTC
- Agent: Claude Code
- Status: approved

## Initial request

> [image]
>
> [image]
>
> The dropdown seems very weird. Why no follow the one for the user account?
>
> Also, I think we can move the slideshow creation/edition pages under the slideshows domain (e.g. `/slideshows/create`) so the URLs are not confusing.
>
> I guess we could merge/remove the two "Slideshows" and "Public slideshows" pages and keep only one of them.

## Discussion

**Claude:**

> The dropdown and the URLs are clear to me. The page merge has one real choice, though: what the single page shows.

**Question:** With a single "Slideshows" page at /slideshows, how should your workspace's slideshows and the public ones fit together? (Guests see only the public ones in the first two options.)

- Two sections on one page (Recommended): Your current workspace's slideshows on top, the public slideshows from other workspaces below. One search filters both.
- One list at a time, with a toggle: The page opens on your workspace's slideshows; a toggle next to the search switches to the public ones. Less scrolling, but the public ones are one click away.
- Only the workspace's slideshows: No public list anywhere. "Public" and "Anyone with the link" would then mean the same thing, so one of the two visibilities should go, and guests have no page to browse.

**Answer:**

> What if the public slideshows are "available" for a given workspace? When accessing a specific workspace, if they are some public slideshows, they will show.

---

**Claude:**

> That's a different idea from my options, and I like it: a workspace becomes something people can visit. I want to be sure I've read it correctly, because it decides what outsiders can see.

**Question:** Here is how I understand it: there is no list of everyone's public slideshows any more. Members opening a workspace see all its slideshows. Anyone else, signed in or not, who opens that workspace's link sees only its public slideshows. Is that right?

- Yes, public per workspace (Recommended): Each workspace's link works as its public page. A workspace with no public slideshows stays closed to outsiders, as today, so its name isn't revealed.
- No, everyone's public ones in each workspace: Every workspace page shows its own slideshows, plus the public slideshows of all other workspaces. Outsiders still can't open a workspace.

**Answer:**

> Yes, public per workspace (Recommended)

**Question:** What should a guest see at /slideshows when their link doesn't name a workspace?

- Send them to sign in (Recommended): Guests have no workspace of their own. After signing in they come back to their slideshows. The header shows guests no "Slideshows" item.
- List workspaces with public slideshows: Guests can browse the workspaces that have public slideshows, then open one. This keeps public slideshows discoverable without a link, but reveals those workspaces' names to everyone.

**Answer:**

> List workspaces with public slideshows

---

**Comment on the plan:**

> [Re: "/slideshows?workspace=<id>"] Why is the query parameter needed if we know which workspace is currently selected by the user?
>
> [Re: "/slideshows/create?workspace=<id>"] Same comment as before.
>
> [Re: "/slideshows/<id>/settings"] Would the link `/edit` better reflect the conventions of Laravel?
>
> [Re: "Anyone can play it, without signing in. Shared workspaces also show it to their visitors."] A formulation such as "A public slideshow allows anyone to play your slideshow. Your worksplace name is displayed for anyone". Something like that, rephase if needed.

## Final plan

<!-- final-plan -->

# One "Slideshows" page, with public slideshows per workspace

## Context

The first round (done, not committed) added the current workspace, its switcher and the creation modal. Feedback on it:

- the switcher's arrow drops below the name; it should look like the account menu;
- slideshow URLs should all be under `/slideshows`;
- "Slideshows" and "Public slideshows" should be one page.

Decisions made with the user:

- **Public slideshows belong to their workspace.** Members see all its slideshows; anyone else with the workspace's link sees only the public ones. There is no list of everyone's public slideshows.
- **Guests at `/slideshows`** see the workspaces that have public slideshows, and open one from there.
- **No `?workspace=` parameter**: the current workspace is already known.
- **Editing is at `/slideshows/<id>/edit`**, following Laravel's conventions.

## Result

| URL | What it shows |
| --- | --- |
| `/slideshows` | Signed in: the current workspace's slideshows. Guest: the workspaces with public slideshows. |
| `/slideshows/create` | Creation form, in the current workspace. |
| `/slideshows/<id>` and `/play` | Unchanged. |
| `/slideshows/<id>/edit`, `/edit/media`, `/edit/order` | Editing (was `/settings…`). |
| `/workspaces/<id>` | **Member:** makes the workspace current and goes to `/slideshows`. **Anyone else:** the workspace's public slideshows. |
| `/workspaces`, `/workspaces/<id>/settings…` | Unchanged. |

`/workspaces/<id>` is the one address that names a workspace. The switcher links to it, and it can be shared: members land on their slideshows, visitors on the public ones.

Workspace settings keep `/settings`: they hold members, invitations and deletion, not just an edit form.

The app is not deployed, so old addresses get no redirects.

## Changes

### 1. Switcher

`components/workspace-switcher.blade.php`: use `flux:profile` instead of `flux:button`, as in `user-menu`: initials, name and arrow on one line; only the initials on small screens. (Flux wraps a button's contents in an inline element, hence the dropped arrow.) The menu keeps its content.

### 2. Who sees what

- `WorkspacePolicy::viewPublicPage(?User, Workspace)`: whoever can `view` the workspace, or anyone when it is shared and has at least one public slideshow with slides.
- If refused: a guest signs in and comes back (as in `AuthorizesSlideshowPlayback`); anyone else gets a 403, as today. Unknown or malformed ID: 404.
- `Slideshow` scope `listedPublicly` (public, with slides), shared by the policy, the visitors' page and the guests' list.
- **Personal workspaces are never open to visitors or listed**, so a person's slideshows aren't gathered on one page. Their public slideshows still play through their own link. This keeps today's rule that their owner stays private.

### 3. Pages and routes

- `pages/slideshows/⚡index.blade.php`: takes over the member's page from `pages/workspaces/⚡show.blade.php` (search, Settings with pending requests, "New slideshow"); for guests, cards of workspaces with their number of public slideshows.
- `pages/workspaces/⚡show.blade.php`: redirects members; shows visitors the workspace name, a search and its public slideshows. Site administrators who aren't members see all its slideshows, the administrator notice and Settings, as now.
- The card grid with its "empty" and "no results" texts becomes a small Blade component used by both pages.
- `pages/slideshows/⚡create.blade.php`: uses the current workspace, fixed when the page opens and named in its breadcrumbs.
- `pages/slideshows/settings/` becomes `pages/slideshows/edit/`, routes `slideshows.settings*` become `slideshows.edit*`, and `<x-slideshow-settings>` becomes `<x-slideshow-edit>`. The labels follow: button "Edit", heading "Edit Welcome screens".
- `RememberCurrentWorkspace` is unchanged; `create-workspace` makes the new workspace current, then opens `/slideshows`.
- `routes/web.php`: `slideshows.create` registered before `/slideshows/{slideshow}`; `workspaces.show` opened to guests.
- `layouts/app.blade.php`: a single "Slideshows" item, for guests too.
- Breadcrumbs of a slideshow for visitors: "Campus Screens > Welcome" only if it is public and its workspace is open to them; otherwise none, so a link-only slideshow doesn't reveal its workspace.

### 4. Text (`lang/en/ui.php`, `lang/fr/ui.php`)

- "Public" visibility, after your suggestion and in the style of the two other choices: "Anyone can play it, without signing in. The name of its workspace is visible to everyone." / « Tout le monde peut le lire, sans se connecter. Le nom de son espace de travail est visible par tous. »
- Strings for the guests' list and editing; the "Public slideshows" ones removed.

## Consequences to note

- **Two tabs:** if you switch workspace in one tab, then click "New slideshow" in another tab still showing the previous one, the form opens for the newly selected workspace. Its breadcrumbs and the switcher show which one.
- **Site administrators** can no longer create a slideshow in a workspace they aren't a member of, as creation uses their current workspace. They can still edit and delete existing ones.
- **Signed-in people** have no list of other workspaces to browse: they need a link. Only guests get the list.

## Tests

- `SlideshowsIndexTest`, rewritten: the current workspace's slideshows and search for members; the guests' list, without personal workspaces or those with nothing public.
- `WorkspaceRoutingTest`: `/workspaces/<id>` switches and redirects members; shows visitors and guests only public slideshows with slides, without member buttons; closed, personal, unknown or malformed workspaces; a guest signs in and comes back.
- `SlideshowManagementTest` / `SlideshowSettingsTest` (renamed `SlideshowEditTest`): creation in the current workspace, editing at the new addresses.
- `SlideshowPlaybackTest`: breadcrumbs for public, link-only and personal slideshows.
- `WorkspaceSwitcherTest`, `WorkspaceSettingsTest`, `AdminWorkspacesTest`, `WorkspacesIndexTest`: same checks on the new addresses. Only the checks about the removed public list, and administrators creating elsewhere, are dropped.

## Verification

1. `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, `npm run build`. No database change.
2. In the browser, by the user: the switcher on wide and narrow windows; switch, then create a slideshow; open `/slideshows` and a workspace's link in a private window.

## Outcome

<!-- outcome -->

> There's now a single "Slideshows" page, all slideshow addresses are under `/slideshows`, and the switcher is built like your account menu. All 270 tests pass, but I haven't seen any of it in a real browser. Nothing is committed, and there's no new database change.
>
> ## What changed
> - **Switcher:** it shows initials, name and arrow on one line. The arrow had dropped because Flux buttons don't lay out custom contents in a row.
> - **Slideshows page:** `/slideshows` shows your current workspace. Guests see the workspaces that have public slideshows and choose one.
> - **Creating and editing:** these are now `/slideshows/create` and `/slideshows/<id>/edit`. The slideshow's "Settings" button and headings now say "Edit" to match.
> - **Workspace link:** `/workspaces/<id>` is the link to share. Members switch to that workspace and land on their slideshows; everyone else sees only its public ones. If it has no public slideshows, guests are asked to sign in and other users are refused.
> - **"Public" description:** it now reads "Anyone can play it, without signing in. The name of its workspace is visible to everyone."
>
> A slideshow shared as "Anyone with the link" no longer shows visitors a link to the list page. It doesn't reveal its workspace either.
>
> ## Good to know
> - **Personal workspaces:** they're never listed or open to visitors, so the "Public" description isn't quite right there: the workspace name isn't shown. It errs on the cautious side, but I can give personal workspaces their own sentence if you like.
> - **Link to your personal workspace:** your own address for it is `/workspaces/personal`, which opens *their* personal workspace for anyone else. Share individual slideshows instead.
>
> ## To check in your browser
> 1. Look at the switcher with a short and a long workspace name, then in a phone-sized window. On phones I also hid the arrows and the "Slideshows" label so the header should fit.
> 2. Switch workspace, then create a slideshow: it should land in the workspace you switched to.
> 3. In a private window, open `/slideshows`, then one of the workspaces listed.
