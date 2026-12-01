# Slideshows: images and videos, built in a 3-step wizard, with private / link ...

<!-- plan-id: 6431a1ad-4a4c-4cfb-aced-e36e45630e8a -->

- Date: 2026-12-01 15:35 UTC
- Agent: Claude Code
- Status: approved

## Initial request

> I now want users to be able to create slideshows.
>
> A slideshow consists of images and/or videos that can be displayed for a given number of seconds/minutes.
>
> A default number of seconds for images and videos are set by slideshow can these defaults as well as each individual slide can have a custom duration.
>
> A slideshow should be created in a step wizard:
>
> - General information.
> - Media upload (limited to defined size, both for images and videos).
> - Order of the slideshow.
>
> A slideshow is linked to a workspace. Everyone in a workspace can manage the slideshows of the workspace. Slideshows can be public or private.

## Discussion

**Question:** What should "public" and "private" mean for a slideshow?

- Public = playable by link (Recommended): Public slideshows can be played without signing in, through a link that includes an unguessable ID, e.g. on a screen in a hall. Private slideshows can only be played by signed-in members of the workspace (and site admins).
- Public = listed for everyone: Public slideshows appear in a list visible to every signed-in user of the app, and can be played by them; private ones stay within the workspace. Nobody plays without signing in.
- Public = playable by any signed-in user: Any signed-in user with the link can play a public slideshow, but it is not listed anywhere; private ones are for workspace members only.

**Answer:**

> I want a mix of the two first solutions. Maybe a new term/options should be set.

**Question:** Where should the uploaded images and videos live?

- In each slideshow (Recommended): Media are uploaded inside a slideshow and belong to it; deleting the slideshow deletes its files. Simplest to build and understand. A shared library can come later.
- Workspace media library: Media are uploaded to the workspace and can be reused in several slideshows. More flexible, but needs a library page and rules for deleting media still in use.

**Answer:**

> In each slideshow (Recommended)

**Question:** What maximum file sizes should uploads have?

- Images 10 MB, videos 200 MB (Recommended): Enough for high-resolution photos and a few minutes of 1080p video. Set in a config file so you can change them later; PHP's upload limits are raised to match.
- Images 5 MB, videos 50 MB: Stricter: keeps storage small, but long or high-quality videos would have to be compressed before upload.
- Images 20 MB, videos 1 GB: Generous: allows long 4K videos, but uploads take long and use a lot of storage.

**Answer:**

> Images 5 MB, videos 50 MB

**Question:** How long should a video slide play by default?

- Whole video unless set (Recommended): A video plays to its end by default. The slideshow's default video duration and each slide's own duration are optional: when set, the video stops after that many seconds (or loops until then if shorter).
- Always a fixed duration: Videos use the slideshow's default video duration (e.g. 30 seconds) or the slide's own duration, like images; the video is cut or looped to fit.

**Answer:**

> Allow both.

---

**Question:** For visibility, would these three levels (like YouTube's) cover what you want?

- Private / Link / Public (Recommended): Private: only workspace members (and site admins) can play it. Anyone with the link: playable without signing in through its unguessable link, but listed nowhere. Public: playable without signing in AND listed on a public page of slideshows.
- Private / Link / Listed for users: Same first two levels, but the third level lists the slideshow for signed-in users of the app only (playable by them); people without an account still need the link.
- Private / Link only: Keep it to two levels for now: private, or playable by anyone with the link. A public listing can be added later.

**Answer:**

> Private / Link / Public (Recommended)

**Question:** Who should see the list of public slideshows, if there is one?

- Everyone, signed in or not (Recommended): A public page (e.g. /slideshows) lists every public slideshow with its workspace name; anyone can open and play them.
- Signed-in users only: The list requires signing in; the slideshows themselves can still be played without an account through their link.

**Answer:**

> Everyone, signed in or not (Recommended)

---

**Comment on the plan:**

> What library/dependency are you planning to use for this?

---

**Comment on the plan:**

> [Re: "No new dependency. Everything uses what is installed:
>
> Uploads: Livewire's WithFileUploads (temporary upload, validation) + Laravel's filesystem (local private disk).
> Reordering: Livewire 4's built-in wire:sort (drag and drop).
> Player: Alpine.js, already bundled with Livewire; native <img> / <video> and the browser Fullscreen API.
> Serving media: Laravel's response()->file() (handles video range requests).
> UI: Flux free (<flux:input type="file">, radio, cards…)."] How would the transitions be made?

---

**Question:** The player would make transitions with Alpine and CSS only. It keeps two stacked layers, the current slide and the next one, with the next already loaded (an image fully decoded, a video buffered and started just before its turn). It then fades one out while the other fades in using Tailwind's opacity transitions, so there's never a black flash between slides. Which transitions should slideshows offer?

- Choice per slideshow (Recommended): A "Transition" setting in step 1: Fade (default, about 0.7 s cross-fade), Slide (the next slide pushes the current one sideways), or None (instant cut). Same CSS technique, no library.
- Fade only: Every slideshow cross-fades between slides; no setting. Simplest; other transitions can come later.
- Choice per slide: Each slide picks how it appears (fade, slide, none), next to its duration in step 3. Most flexible, but more settings to manage.

**Answer:**

> Choice per slideshow (Recommended)

## Final plan

<!-- final-plan -->

# Slideshows: images and videos, built in a 3-step wizard, with private / link / public visibility

## Context

Workspaces exist but hold nothing yet (the workspace page says "The resources of this workspace will appear here."). The first resource is the **slideshow**: a sequence of uploaded images and videos, each shown for a duration, played full screen (e.g. on a screen in a hall). Every member of a workspace manages its slideshows.

Decisions made with the user:

- **Media live in their slideshow** (no shared library): deleting a slide or slideshow deletes its files.
- **Size limits:** images 5 MB, videos 50 MB (configurable).
- **Durations:** each slideshow has a default image duration (seconds) and a default video duration that is either **the whole video** or **a number of seconds**. Each slide can override it: images → default or N seconds; videos → default, whole video, or N seconds (a shorter video loops until N, a longer one stops at N).
- **Visibility, three levels (like YouTube):**
  - **Private** — only workspace members (and site administrators) can play it.
  - **Anyone with the link** — playable without signing in through its unguessable link, listed nowhere.
  - **Public** — playable without signing in **and** listed on a public page `/slideshows` that everyone (signed in or not) can open.
- **Wizard:** 1. General information → 2. Media upload → 3. Order (and per-slide durations). The same three steps serve editing afterwards.

## Dependencies

**No new dependency.** Everything uses what is installed:

- Uploads: Livewire's `WithFileUploads` (temporary upload, validation) + Laravel's filesystem (`local` private disk).
- Reordering: Livewire 4's built-in `wire:sort` (drag and drop).
- Player: Alpine.js, already bundled with Livewire; native `<img>` / `<video>`, the browser Fullscreen API, and Tailwind CSS transitions (opacity / translate) for the fade and slide effects.
- Serving media: Laravel's `response()->file()` (handles video range requests).
- UI: Flux free (`<flux:input type="file">`, radio, cards…).

Consequences of staying dependency-free: no image resizing or thumbnails (images are shown as uploaded, scaled by CSS), no video transcoding (only MP4/WebM, which browsers play), and no server-side reading of a video's length (the total duration shows "+ N videos" for videos playing whole). These would need `intervention/image` (plus the GD or Imagick PHP extension, not installed here) and FFmpeg (`php-ffmpeg/php-ffmpeg` plus the `ffmpeg` binary) — possible later if needed.

## Data model (one migration `create_slideshows_tables`)

- `slideshows`: `uuid('id')->primary()` (`HasUuids`, like `Workspace`), `foreignUuid('workspace_id')->constrained()->cascadeOnDelete()`, `string('name')`, `text('description')->nullable()`, `enum('visibility', ['private', 'link', 'public'])->default('private')`, `unsignedSmallInteger('image_duration')` (seconds), `unsignedSmallInteger('video_duration')->nullable()` (null = whole video), `enum('transition', ['fade', 'slide', 'none'])->default('fade')`, `string('share_token', 64)->unique()` (`Str::random(40)`, generated on creation — the UUIDv7 ID is partly time-based so it is not used as the secret), timestamps.
- `slides`: `id`, `foreignUuid('slideshow_id')->constrained()->cascadeOnDelete()`, `enum('type', ['image', 'video'])`, `string('path')`, `string('original_name')`, `string('mime_type')`, `unsignedInteger('size')`, `unsignedInteger('position')`, `enum('duration_mode', ['default', 'custom', 'full'])->default('default')` (`full` only for videos), `unsignedSmallInteger('duration')->nullable()` (used when `custom`), timestamps.

## Code

1. **Enums** (`app/Enums`, TitleCase keys, `label()` translated like `AuthProvider`): `SlideshowVisibility` (Private, Link, Public), `SlideshowTransition` (Fade, Slide, None), `SlideType` (Image, Video), `SlideDurationMode` (Default, Custom, Full).
2. **Config** `config/slideshows.php`: `max_image_size` (5120 KB), `max_video_size` (51200 KB), `image_mimes` (jpg, jpeg, png, gif, webp), `video_mimes` (mp4, webm — formats browsers play natively; no transcoding), default durations for new slideshows (image 10 s, video = whole video), `disk` (`local`, i.e. private `storage/app/private`).
3. **Upload limits:** publish Livewire's config (`php artisan livewire:publish --config`) and set `temporary_file_upload.rules` to `['required', 'file', 'max:51200']` (Livewire's default caps temporary uploads at 12 MB). PHP's limits are 2 MB / 8 MB here: `.devcontainer/post-create.sh` writes `/usr/local/etc/php/conf.d/uploads.ini` (`upload_max_filesize = 55M`, `post_max_size = 60M`); README notes the production requirement.
4. **Models** (`php artisan make:model … --factory`):
   - `Slideshow`: `HasUuids`; fillable name, description, visibility, image_duration, video_duration; casts; `workspace()`, `slides()` (ordered by `position`); `durationFor(Slide): ?int` (null = play the whole video); `playableSlidesJson()` for the player; `deleting` hook removes its storage directory `slideshows/{id}`; `creating` hook sets `share_token`.
   - `Slide`: casts `type`, `duration_mode`; `slideshow()`; `deleted` hook removes its file.
   - `Workspace`: `slideshows()` relation; `deleting` hook deletes its slideshows through Eloquent so their files are removed (the DB cascade alone would leave files behind).
5. **Policy** `SlideshowPolicy` (auto-discovered): `viewAny`/`create` (member of the workspace or site administrator — reuses `WorkspacePolicy::view`), `update`/`delete` (same, for the slideshow's workspace), `play(?User, Slideshow)` (link/public: anyone; private: member or site administrator).
6. **Routes** (`routes/web.php`), slideshow routes scoped to their workspace (`->scopeBindings()`, so another workspace's slideshow 404s):
   - `auth` group, `->can('view', 'workspace')`:
     - `/workspaces/{workspace}/slideshows/create` → `pages::slideshows.create` (step 1 for a new slideshow) — `slideshows.create`
     - `/workspaces/{workspace}/slideshows/{slideshow}` → `pages::slideshows.show` — `slideshows.show`
     - `/workspaces/{workspace}/slideshows/{slideshow}/edit` → `pages::slideshows.edit.general` (step 1) — `slideshows.edit`
     - `.../edit/media` → `pages::slideshows.edit.media` (step 2) — `slideshows.edit.media`
     - `.../edit/order` → `pages::slideshows.edit.order` (step 3) — `slideshows.edit.order`
   - Public: `/slideshows` → `pages::slideshows.public` (list) — `slideshows.public`; `/play/{slideshow:share_token}` → `pages::slideshows.play` — `slideshows.play`; `/play/{slideshow:share_token}/slides/{slide}` → `SlideMediaController` (streams the file with `response()->file()`, which supports the range requests videos need; checks `play` and that the slide belongs to the slideshow). Private slideshow + guest → redirect to sign in, then back.
7. **Pages** (Livewire single-file pages, Flux free components, existing conventions):
   - **Workspace page** (`⚡show.blade.php`): replaces the placeholder with the workspace's slideshows (cards like the workspaces list: name, visibility badge, slide count, link to the slideshow) and a "New slideshow" button; empty state text.
   - **Wizard steps** share a component `x-slideshow-wizard` (breadcrumbs Workspaces › {workspace} › {slideshow} › Edit, title, a step indicator "1 General · 2 Media · 3 Order" with the current step highlighted and completed steps linked, then the step's content and Back / Next buttons).
     - **Step 1 — General:** name (required, max 255), description (optional), visibility (radio with an explanation per level), default image duration (seconds, 1–3600), default video duration (radio "Whole video" / "Fixed duration" + seconds), transition (radio: Fade — default, Slide, None). On create: saves the slideshow and goes to step 2; on edit: saves and stays (Next goes to step 2).
     - **Step 2 — Media:** `WithFileUploads`, `<flux:input type="file" multiple>` accepting the configured types; each file is validated by type (image vs video, detected from its MIME type) and size, stored on the private disk under `slideshows/{id}/`, and appended as a slide at the end. The step lists the slides (thumbnail: `<img>` or `<video preload="metadata">` served by the media route, name, size) with a delete button (`<x-modal>` confirmation). Validation errors per file name.
     - **Step 3 — Order:** the slides in order with `wire:sort` (Livewire 4 drag-and-drop) to reorder (`position` rewritten in one transaction), and per slide a duration choice: "Default (10 s / whole video)", "Whole video" (videos only), "Custom" + seconds. Shows the total duration (videos playing whole count as "+ N videos"). "Finish" → slideshow page with a toast.
   - **Slideshow page** (`slideshows.show`): breadcrumbs, name, description, visibility badge, slide count and total duration, "Play" button, "Edit" button, the share link (`copyable` input) when visibility is link or public, delete (`<x-modal>`).
   - **Player** (`slideshows.play`): a separate minimal full-screen layout `layouts/player.blade.php` (black background, no header). Alpine cycles through the slides in a loop: images for their duration; videos autoplay **muted** (browsers block sound without a click), loop to fill a custom duration, stop at it, or play to the end for "whole video"; **transitions** with two stacked layers (current and next): the next slide is loaded beforehand (image decoded with `img.decode()`, video buffered and started just before its turn), then the layers swap with Tailwind transitions — *Fade*: ~0.7 s opacity cross-fade; *Slide*: the next layer slides in from the right while the current one slides out (`translate-x`); *None*: instant cut — so there is never a black flash; a fullscreen button and a small play/pause control that fade out. Empty slideshow → message.
   - **Public list** (`slideshows.public`): public slideshows with at least one slide, newest first, name + workspace name (nothing for a personal workspace, to avoid exposing the person), paginated, linking to the player. A "Slideshows" link in the header for everyone.
8. **Translations** `lang/{en,fr}/ui.php`: new `slideshows` group (`visibility` label/options/descriptions, wizard steps, durations, upload errors, toasts, player, public list), following the existing nested style.
9. **Seeder** `DevelopmentSeeder`: a slideshow per shared workspace (one of each visibility), with a few small generated PNG slides written by `SlideFactory` (no GD here, so from a tiny embedded PNG) so the player can be tried right away.

Follow the project guidelines: every modal through `<x-modal>`, every table with a header row; load the `livewire-development`, `fluxui-development`, `laravel-best-practices` and `testing-best-practices` skills; `search-docs` for Livewire file uploads, `wire:sort`, scoped bindings and `response()->file`.

## Tests (Pest, feature)

- `SlideshowPolicyTest` / routing: members and site administrators manage a workspace's slideshows; non-members get 403; a slideshow of another workspace 404s under the wrong workspace.
- `SlideshowWizardTest`: step 1 creates the slideshow (validation: name, durations range, visibility enum) and redirects to step 2; editing saves; step 2 stores images and videos on a fake disk (`Storage::fake`), rejects other types and files over the limits (5 MB / 50 MB) with a message naming the file; deleting a slide removes its file; step 3 reorders (`position`) and saves per-slide duration modes (full rejected for images).
- `SlideshowPlaybackTest`: private → members/admins play it, guests redirected to sign in, other users 403; link and public → guests play it; the media route streams only slides of that slideshow and follows the same rules; durations resolve correctly (`durationFor`).
- `PublicSlideshowsTest`: lists only public slideshows with slides; private and link ones never appear; personal workspaces are not named.
- `SlideshowDeletionTest`: deleting a slideshow, and deleting a workspace, removes the files.
- Workspace page lists its slideshows; `DevelopmentSeederTest` covers the seeded slideshows.

## Verification

- `php artisan migrate:fresh --seed --seeder=DevelopmentSeeder` (asks first: it wipes the local data); check tables with Boost `database-schema`.
- `php artisan test --compact`; `vendor/bin/pint --dirty --format agent` (+ `--blade`); `npm run build`.
- Manual: create a slideshow through the 3 steps with an image and a short MP4; reorder; set a custom duration; play it; switch visibility and open the link in a private window (link/public play, private asks to sign in); check `/slideshows` lists only the public one; try a 6 MB image and a 60 MB video (rejected).

## Outcome

<!-- outcome -->

> Slideshows are in place, as planned and with no new dependency. The full suite passes (212 tests, 38 of them new), and both CI format checks and `npm run build` pass. Nothing has been tried in a browser yet, and the player in particular is JavaScript that no test exercises.
>
> **What you can do now**
> - **Workspace page:** the old placeholder text is replaced by the workspace's slideshows and a "New slideshow" button. Every member and site admin can manage them.
> - **Three-step wizard:**
>   1. **General:** name, description, visibility, default image duration, default video duration (whole video or fixed seconds), and the transition (fade, slide or none).
>   2. **Media:** upload several files at once. Images (JPG, PNG, GIF, WebP) up to 5 MB, videos (MP4, WebM) up to 50 MB. A refused file is listed by name with the reason, without blocking the others. Each slide can be deleted, with a confirmation.
>   3. **Order:** drag to reorder. Each slide keeps the default duration, gets its own, or (for videos) plays whole. The total duration is shown.
>
>   After creation, the same three steps serve for editing.
> - **Slideshow page:** previews, total duration, Play, Edit, Delete (with a confirmation), and the copyable link when it's shared by link or public.
> - **Player** at `/play/{token}`: full screen, no header, loops. The next slide loads in advance and the change uses the chosen transition. Videos play muted, because browsers block autoplay with sound. Pause and fullscreen controls appear when you move the mouse; space pauses, F toggles fullscreen.
> - **Public slideshows page** (`/slideshows`, linked in the header): everyone can open it. It lists public slideshows that have at least one slide. A personal workspace's name is never shown, to protect its owner.
>
> **Visibility rules**
> - **Private:** members and site admins can play it. A guest is sent to sign in, then back.
> - **Anyone with the link:** playable without an account, but only through a 40-character secret token in the link, not the slideshow's ID.
> - **Public:** playable without an account, and also listed.
>
> Image and video files are only ever served after these checks.
>
> **Deviations from the plan**
> - **No PHP limit change:** Livewire 4 uploads large files in chunks, which gets around PHP's 2 MB upload limit. So I only raised Livewire's own 12 MB cap to 50 MB in the newly published `config/livewire.php`, and left the devcontainer and README alone.
> - **Image or video detection:** a file's type comes from what its content says it is, checked against the accepted formats, rather than from the MIME type alone.
> - **File sizes:** shown with a small helper of my own, because Laravel's built-in one needs PHP's `intl` extension, which isn't installed.
>
> **Other changes you should know about**
> - **`.prettierignore`** now also ignores the Boost-generated Socialite skill and the test-only upload folder. CI's format check would otherwise fail on them.
> - **Pint** re-wrapped a few long Blade expressions in some pages from earlier work.
> - **Local database:** I ran `php artisan migrate` on your local database to add the two new tables. Nothing was deleted.
>
> **To try it**
> - **Seeded demo:** the development seeder now adds a 4-slide slideshow in each shared workspace, one of each visibility, with one-colour images. Running it means `php artisan migrate:fresh --seed --seeder=DevelopmentSeeder`, which wipes your local data, so I haven't run it.
> - **Your own slideshow:** create one in your personal workspace instead.
> - **What to check first:** the player's transitions, and a real MP4 playing.
>
> Nothing is committed.
