# One menu for the account and workspaces; "Public" only in shared workspaces

<!-- plan-id: f1a9b8c8-c64b-4b9a-8d6d-c43c109e35ac -->

- Date: 2026-12-11 11:37 UTC
- Agent: Claude Code
- Status: approved

## Initial request

> Give personal workspaces their own sentence for "Public"

## Discussion

**Comment:**

> What do you think of merging the user button and the workspaces button? It could become the center place to switch "accounts"/workspaces.

---

**Question:** If the account and workspace menus become one, what should its button in the header show?

- Your initials + workspace name (Recommended): You always see who you are and where you're working. On phones only the initials fit; the workspace name is still shown under the "Slideshows" heading.
- Only your initials: The most compact header, with the same menu. The current workspace is only visible in the page itself, so it's easier to create something in the wrong one.
- Keep two separate menus: Nothing changes: the workspace switcher and the account menu stay side by side.

**Answer:**

> Your initials + workspace name (Recommended)

**Question:** Should I also give "Public" its own sentence in personal workspaces? Proposed: "Anyone can play it, without signing in. Your personal workspace is not shown, so share the slideshow's link."

- Yes, with that sentence: Shown when creating or editing a slideshow in a personal workspace, in English and French. Shared workspaces keep the current sentence.
- Yes, but reword it: Tell me what it should say instead, using "Other" or the notes.
- No, leave it: Personal workspaces keep the same sentence as shared ones, about the workspace name being visible to everyone.

**Answer:**

> Would disabling the option the better of both world? Only slideshows created in workspaces can be public.

## Final plan

<!-- final-plan -->

# One menu for the account and workspaces; "Public" only in shared workspaces

## Context

- The header has two similar menus side by side: the workspace switcher and the account menu. They become one. Its button shows the user's initials and the current workspace's name, as "New slideshow" creates in that workspace.
- In a personal workspace, "Public" does nothing more than "Anyone with the link", because personal workspaces are never open to visitors. It can no longer be chosen there. This replaces the idea of a separate sentence.

## 1. One menu

```text
BeeScreens  Slideshows          (theme) (lang)  [AL] Campus Screens v
                                                | Ada Lovelace
                                                | [Administrator]
                                                |---------------------
                                                | Workspaces
                                                |   Personal workspace
                                                | ✓ Campus Screens
                                                |   Library Displays
                                                | + Create a workspace
                                                |   Manage workspaces
                                                |---------------------
                                                | Administration
                                                |   Users
                                                |   Workspaces
                                                |---------------------
                                                |   Sign out
```

- `components/user-menu.blade.php` takes over the content of `components/workspace-switcher.blade.php`, which is deleted along with its use in `layouts/app.blade.php`.
- Button: `flux:profile` with the workspace as `name` and the user as `avatar:name`, so the initials stay the person's. Long names are cut off. As now, the workspace name is hidden below the `lg` width and the arrow on phones.
- Its label for screen readers becomes "Account menu, current workspace: Campus Screens" / « Menu du compte, espace de travail actuel : Campus Screens », replacing the two current labels.
- The "Workspaces" and "Administration" sections use `flux:menu.group` with a heading. "Administration" only appears for site administrators.
- Only the workspace list scrolls when it is long, so "Sign out" stays in reach.
- Guests keep the "Sign in" button.

## 2. "Public" only in shared workspaces

- `SlideshowVisibility::isAvailableIn(Workspace)`: false for `Public` in a personal workspace. Used by both the form and its validation.
- `slideshow-general-fields`: in a personal workspace, "Public" stays visible but disabled, described as "Only slideshows of shared workspaces can be public." / « Seuls les diaporamas des espaces de travail partagés peuvent être publics. » Seeing it there explains why a colleague has it and you don't.
- The workspace is passed down from `pages/slideshows/⚡create` and `pages/slideshows/edit/⚡general` through `<x-slideshow-general-form>`.
- `SlideshowForm::toAttributes(Workspace)` refuses it on the server too, so it can't be forced from the browser.
- Correct the comment on `Public` in the enum, which still mentions the removed public slideshows page.
- No data to convert: the local database has no public slideshow in a personal workspace. The rules keeping personal workspaces closed to visitors stay, as a safeguard.

## Tests

- `WorkspaceSwitcherTest`: same checks on the merged menu; the list, creation and management links come before "Sign out"; guests have none of it.
- `HomePageTest`: initials are the person's, not the workspace's; "Administration" only for administrators.
- `SlideshowEditTest`: in a personal workspace, "Public" is disabled and refused when creating and editing, while the two others are accepted; in a shared workspace it is still accepted.

## Verification

1. `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, `npm run build`. No database change.
2. In the browser, by the user: the button with a short and a long workspace name, on wide and phone-sized windows; switching, creating a workspace and signing out from the menu; the disabled option in a personal workspace.

## Outcome

<!-- outcome -->

> The header now has one menu for your account and workspaces, and slideshows in personal workspaces can no longer be set to "Public". All 273 tests pass and the assets are rebuilt. I haven't seen it in a browser, and nothing is committed.
>
> **One menu**
> - The button shows your initials and the current workspace's name. Long names are cut off, and smaller windows show only the initials.
> - The menu shows your name, then **Workspaces** (your list, "Create a workspace", "Manage workspaces"), then **Administration** for administrators only, then "Sign out".
> - If you have many workspaces, only that list scrolls, so "Sign out" stays in reach.
> - The old switcher is gone; the menu is in [user-menu.blade.php](resources/views/components/user-menu.blade.php).
>
> **"Public" only in shared workspaces**
> - In a personal workspace, "Public" is still listed but greyed out, with "Only slideshows of shared workspaces can be public."
> - The server refuses it too, when creating or editing a slideshow, so it can't be forced from the browser. The rule is in [SlideshowVisibility.php](app/Enums/SlideshowVisibility.php).
> - None of your existing slideshows needed changing.
>
> **To check in the browser**
> 1. The button with a short and a long workspace name, in a wide window and a phone-sized one.
> 2. Switching workspace, creating one and signing out from the menu.
> 3. The greyed-out "Public" option when creating a slideshow in your personal workspace.
