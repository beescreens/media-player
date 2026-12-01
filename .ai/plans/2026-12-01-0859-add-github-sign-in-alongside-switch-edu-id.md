# Add GitHub sign-in alongside Switch edu-ID

<!-- plan-id: 67effbcf-57dc-413b-8c4b-842203eb2bbd -->

- Date: 2026-12-01 08:59 UTC
- Agent: Claude Code
- Status: approved

## Initial request

> I now want to integrate GitHub authentication.

## Discussion

**Claude:**

> The current setup is edu-ID-only: `users.eduid_sub` is required, and the login and logout routes are tied to edu-ID. Before I write the plan, I need three product decisions from you.

**Question:** If someone signs in with GitHub and with Switch edu-ID, should they end up with the same account?

- Separate accounts (Recommended): Each provider identity is its own user, keyed by its stable ID (edu-ID sub / GitHub user ID). Simple and safe: no account takeover via unverified emails. Roles are given per account.
- Merge by verified email: A GitHub sign-in with a verified email matching an existing user signs in that user. Convenient, but edu-ID emails are not always released, and it trusts emails across providers.
- Link from account menu: Separate by default; a signed-in user can attach the other provider to their account. Most flexible, more UI and code.

**Answer:**

> Separate accounts (Recommended)

**Question:** How should the sign-in choice appear in the header, which today has a single 'Sign in with Switch edu-ID' button?

- Dropdown on Sign in (Recommended): One 'Sign in' button opening a menu: 'Switch edu-ID' and 'GitHub'. Keeps the header compact.
- Two header buttons: Two buttons side by side in the header.
- Dedicated sign-in page: A /login page listing both providers; the header button links to it.

**Answer:**

> Dedicated sign-in page

**Question:** Has the users table been deployed anywhere, or can the initial migration still be edited in place (as was done for roles)?

- Edit initial migration (Recommended): Nothing deployed: make eduid_sub nullable and add github_id in 0001_01_01_000000_create_users_table.php.
- New migration: Add a separate migration altering the users table.

**Answer:**

> Edit initial migration (Recommended)

---

**Comment on the plan:**

> [Re: "Migration database/migrations/0001_01_01_000000_create_users_table.php: eduid_sub becomes ->nullable()->unique(); add github_id string ->nullable()->unique() after it."] Would a single column containing e.g. `sub_id` with a dedicated column `provider`/`sub_entity` be better suited?

## Final plan

<!-- final-plan -->

# Add GitHub sign-in alongside Switch edu-ID

## Context

Users can only sign in with Switch edu-ID today (`users.eduid_sub` is required, `login` route redirects straight to edu-ID, logout always ends the edu-ID session). We want GitHub as a second sign-in provider.

Decisions made with the user:

- **Separate accounts**: each provider identity is its own user, keyed by its stable ID (edu-ID `sub` / GitHub user ID). No merging by email.
- **Dedicated sign-in page** at `/login` listing both providers; the header "Sign in" button links to it.
- **Edit the initial migration in place** (nothing deployed yet).
- **Generic identity columns** `provider` + `provider_id` instead of one column per provider.

Laravel Socialite (already installed, `^5.33`) ships a `github` driver, so no new dependency.

## Changes

1. **Enum** `app/Enums/AuthProvider.php` (string-backed, like `app/Enums/Role.php`): `EduId = 'eduid'`, `GitHub = 'github'`, with a `label()` method (`Switch edu-ID` / `GitHub`) used by `user:list`.

2. **Migration** `database/migrations/0001_01_01_000000_create_users_table.php`: replace `eduid_sub` with a generic identity pair — `$table->enum('provider', ['eduid', 'github'])` and `$table->string('provider_id')`, with `$table->unique(['provider', 'provider_id'])`. Both are required: every account comes from exactly one provider (`provider_id` holds the edu-ID pairwise `sub` or the GitHub user ID). A new provider later needs only an enum case, no new column.

3. **Model** `app/Models/User.php`: `#[Fillable(['provider', 'provider_id', 'name', 'email'])]`; cast `provider` to `AuthProvider`; `displayName()` falls back `name ?? email ?? provider_id`.

4. **Factory** `database/factories/UserFactory.php`: default `provider => AuthProvider::EduId`, `provider_id => fake()->unique()->uuid()`; add a `withGitHub()` state (`provider => AuthProvider::GitHub`, `provider_id => (string) fake()->unique()->randomNumber(8)`). Update every `eduid_sub` reference (including the seeders: `DatabaseSeeder`, `DevelopmentSeeder` if they set it).

5. **Config** `config/services.php`: add `github` => `client_id`, `client_secret`, `redirect` (`env('GITHUB_REDIRECT_URI', '/auth/github/callback')`). `.env.example`: add `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET`, `GITHUB_REDIRECT_URI="${APP_URL}/auth/github/callback"` with a comment pointing to the README.

6. **New `app/Http/Controllers/GitHubController.php`** (`php artisan make:controller`), mirroring `EduIdController`:
   - `redirect()`: `Socialite::driver('github')->redirect()` (default `user:email` scope gives the primary verified email).
   - `callback()`: `error` query → back to `login` with `ui.common.auth.cancelled`; catch `InvalidStateException|GuzzleException` → back to `login` with `ui.common.auth.failed`; `User::updateOrCreate(['provider' => AuthProvider::GitHub, 'provider_id' => (string) $githubUser->getId()], ['name' => $githubUser->getName() ?? $githubUser->getNickname(), 'email' => $githubUser->getEmail()])`; `Auth::login`, regenerate session, `redirect()->intended(route('home'))`.

7. **Sign-out**: move `logout()` out of `EduIdController` into a new invokable `app/Http/Controllers/LogoutController.php`. It reads the user's `provider` before ending the app session, then redirects to the edu-ID end-session endpoint **only for** `AuthProvider::EduId` users (with the `eduid_id_token` hint when present). GitHub users go to `home`, because GitHub has no end-session endpoint. The `endSessionUrl()` helper moves with it.

8. **`EduIdController`**: `updateOrCreate(['provider' => AuthProvider::EduId, 'provider_id' => $eduIdUser->getId()], …)`; cancelled/failed now redirect to `login` (the sign-in page, so the user can retry) instead of `home`; remove `logout()`.

9. **Routes** `routes/web.php` (guest group):
   - `Route::livewire('/login', 'pages::login')->name('login')` — the `auth` middleware already redirects guests to `route('login')`.
   - `/auth/eduid` → `eduid.redirect`, `/auth/eduid/callback` → `eduid.callback` (unchanged URLs, so the Resource Registry redirect URI stays valid).
   - `/auth/github` → `github.redirect`, `/auth/github/callback` → `github.callback`.
   - `POST /logout` → `LogoutController`, name `logout`.

10. **Sign-in page** `resources/views/pages/⚡login.blade.php`, a Livewire SFC following `⚡home.blade.php` (title + description via `render()`): heading, short text, and two full-width `flux:button`s linking to `eduid.redirect` and `github.redirect`. Load the `fluxui-development` and `livewire-development` skills before writing it. The layout already shows `session('error')`, so errors appear on this page.

11. **Header** `resources/views/components/user-menu.blade.php`: the guest button reads `ui.common.auth.sign_in` ("Sign in") and still links to `route('login')`.

12. **Translations** `lang/en/ui.php` and `lang/fr/ui.php`:
    - `common.auth.sign_in`: "Sign in" / "Se connecter".
    - `common.auth.failed`: "Sign-in failed. Please try again." / "La connexion a échoué. Veuillez réessayer." (provider-neutral).
    - New `login` group: `title`, `description`, `introduction`, `with_eduid` ("Sign in with Switch edu-ID"), `with_github` ("Sign in with GitHub") and French equivalents.

13. **`user:list`** `app/Console/Commands/ListUsers.php`: add a "Provider" column (`$user->provider->label()`) so two accounts with the same email can be told apart.

14. **README**: change "Users sign in with Switch edu-ID only" to cover both providers; add a "Sign-in with GitHub" section: create a GitHub OAuth App per environment (Settings → Developer settings → OAuth Apps), Homepage URL = `APP_URL`, callback = `APP_URL/auth/github/callback`, copy client ID/secret into `.env`, `php artisan config:clear`.

## Tests (Pest)

- **New `tests/Feature/GitHubLoginTest.php`** (mirror `EduIdLoginTest.php`, mocking `Socialite::shouldReceive('driver->user')` with a `Laravel\Socialite\Two\User`): redirect goes to `github.com/login/oauth/authorize` with client ID and callback URI; first sign-in creates the account; returning user updated not duplicated; identified by provider + ID, not email (an edu-ID user with the same email, or an edu-ID user whose `provider_id` equals the GitHub ID, stays separate); nickname used when no name; intended URL honoured; cancelled / invalid state / Guzzle failure → redirect to `login` with error, guest; signed-in users can't hit `github.redirect`/`github.callback`.
- **New `tests/Feature/LoginPageTest.php`**: guests see both provider links (`route('eduid.redirect')`, `route('github.redirect')`); signed-in users are redirected home; a protected route sends guests here.
- **Update `EduIdLoginTest.php`**: `eduid_sub` assertions → `provider`/`provider_id`; `route('login')` → `route('eduid.redirect')`; cancelled/failed assertions → `route('login')`; guest-only dataset → `['login', 'eduid.redirect', 'eduid.callback']`.
- **Update `EduIdLogoutTest.php`**: add "a GitHub user is signed out and returned home" (`User::factory()->withGitHub()` → redirect to `home`, guest).
- **Update `HomePageTest.php`**: expect "Sign in" text and `route('login')`.
- **Update `UserRoleCommandsTest.php`**: `user:list` shows the provider column.

## Verification

- `php artisan migrate:fresh --seed` then `php artisan test --compact tests/Feature/GitHubLoginTest.php tests/Feature/LoginPageTest.php tests/Feature/EduIdLoginTest.php tests/Feature/EduIdLogoutTest.php tests/Feature/HomePageTest.php tests/Feature/UserRoleCommandsTest.php`, then the full suite.
- `vendor/bin/pint --dirty --format agent`.
- Manual: with a GitHub OAuth App configured in `.env`, open `/login`, sign in with GitHub, check the header shows the name, sign out (lands on home), and confirm edu-ID sign-in/out still works.

## Outcome

<!-- outcome -->

> GitHub sign-in now works alongside Switch edu-ID, and the full test suite passes (76 tests). I haven't tried it in a browser with a real GitHub app.
>
> **What changed**
> - **Users table:** `eduid_sub` is replaced by a `provider` + `provider_id` pair, unique together, as you suggested. `provider_id` holds the edu-ID subject or the GitHub user ID, and a new enum, [AuthProvider.php](app/Enums/AuthProvider.php), lists the two providers. Adding another provider later only needs a new enum value and a new value in the migration's column type.
> - **Sign-in page:** `/login` ([⚡login.blade.php](resources/views/pages/⚡login.blade.php)) offers both providers, and the header button now just says "Sign in". When a sign-in is cancelled or fails, the user lands back on this page with the error shown, so they can retry.
> - **GitHub sign-in:** handled by the new [GitHubController.php](app/Http/Controllers/GitHubController.php). If the GitHub user has no name set, their GitHub username is used. Socialite already includes GitHub, so there's no new dependency.
> - **Sign-out:** moved to [LogoutController.php](app/Http/Controllers/LogoutController.php). edu-ID users still have their edu-ID session ended too. GitHub has no way to do that, so GitHub users are signed out of the app only and sent to the home page.
> - **Separate accounts:** a GitHub sign-in and an edu-ID sign-in always create two accounts, even with the same email. `user:list` now has a Provider column so you can tell them apart.
> - **Other files:** the GitHub settings are added to [.env.example](.env.example), the README has a section on creating a GitHub OAuth App, the translations are updated in English and French, and there are new tests in [GitHubLoginTest.php](tests/Feature/GitHubLoginTest.php) and [LoginPageTest.php](tests/Feature/LoginPageTest.php).
>
> **Before you try it locally**
> 1. Run `php artisan migrate:fresh --seed`. I edited the initial migration rather than adding a new one, and I didn't run this myself because it wipes your local database.
> 2. Register a GitHub OAuth App with the callback URL `APP_URL/auth/github/callback` (the README has the steps), then set `GITHUB_CLIENT_ID` and `GITHUB_CLIENT_SECRET` in `.env`.
>
> The config was cached in `bootstrap/cache`, which made the tests fail with errors like 419 and 500, so I ran `php artisan config:clear`. The `composer test` script does the same thing.
>
> Nothing is committed.
