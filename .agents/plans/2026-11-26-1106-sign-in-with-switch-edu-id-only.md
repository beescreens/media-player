# Sign in with Switch edu-ID only, with roles managed in the app

<!-- plan-id: 821b44b0-c772-4457-8b31-10fcad6fb60a -->

- Date: 2026-11-26 11:06 UTC
- Agent: Claude Code
- Status: approved

## Initial request

> I want to add Switch eduID login/authentication.
>
> This authentication should replace all username/password authentication
> provided by Laravel and should be the sole way to login.

## Discussion

**Claude:**

> I've checked how sign-in could work: Switch edu-ID supports OpenID Connect,
> and the `socialiteproviders/eduid` package supports Laravel 13. A few
> decisions are yours before I write the plan.

**Question:** Who may sign in with Switch edu-ID? (The app has no sign-in pages
today, only a users table with a password column.)

- Anyone (Recommended): Any edu-ID holder can sign in; their account is created
  on first sign-in from their edu-ID name and email.
- Existing users only: Only people whose account already exists (matched by
  edu-ID identifier or email) can sign in; others are refused.
- Allowed list: Only edu-ID holders from a configured list (e.g. email domains
  or home organizations) can sign in.

**Answer:**

> Allowed list

**Question:** What should signing out do?

- App and edu-ID (Recommended): Sign out of the app, then end the edu-ID session
  through its end-session endpoint, so the next person on a shared computer must
  sign in again.
- App only: Sign out of the app only; the edu-ID session stays open, so signing
  in again is instant.

**Answer:**

> App and edu-ID (Recommended)

**Question:** How should the users table change (remove password and reset
tokens, add the edu-ID identifier)?

- Edit initial migration (Recommended): The app isn't deployed, so change the
  existing users migration directly; your local database needs
  `php artisan migrate:fresh`.
- New migration: Add a migration that alters the table, keeping history; useful
  if a database with data already exists somewhere.

**Answer:**

> Edit initial migration (Recommended)

**Question:** Do you already have Switch edu-ID client credentials (from the
Switch Resource Registry)?

- Not yet: I'll add placeholders in .env.example and test with fakes; the plan
  includes what to register (redirect URL, scopes) and the test IdP option.
- Test IdP credentials: Registered on login.test.eduid.ch; I'll make the test
  IdP switchable via .env.
- Production credentials: Registered on login.eduid.ch.

**Answer:**

> Not yet

---

**Question:** What should the allowed list match on?

- Email addresses: Exact verified email addresses, e.g. alice@heig-vd.ch.
  Precise, but each person must be added.
- Email domains: Verified email domains, e.g. heig-vd.ch. Simple, but edu-ID's
  main email is chosen by the user, so it may be a private address.
- Home organizations: edu-ID affiliation (swissEduIDLinkedAffiliation, e.g.
  heig-vd.ch). Most reliable for institution members, but requires the extra
  User.Read scope approved by Switch.
- Addresses and domains: Both exact addresses and whole domains, checked against
  verified emails.

**Answer:**

> Home organizations

**Question:** Where should the allowed list live?

- Config / .env (Recommended): A comma-separated value in .env read by
  config/services.php; changing it needs a config change, no admin UI.
- Database: A table of allowed entries, managed for now with an Artisan command
  (an admin UI could come later).

**Answer:**

> Config / .env (Recommended)

---

**Comment on the plan:**

> [Re: "vendor/bin/pint --dirty --format agent"] Also validate with Blade
> support. You can now use `composer format` if needed.
>
> [Re: "To register with Switch (Resource Registry, rr.aai.switch.ch) OpenID
> Connect resource, approving organization "Switch edu-ID [Test]" first, your
> organization for production. Redirect URI: <APP_URL>/auth/eduid/callback;
> post-logout redirect URI (Service Location): <APP_URL>/. Scopes: openid
> profile email https://eduid.ch/scope/userinfo.read; required attributes: name,
> email, swissEduIDLinkedAffiliation. The intended audience can also be
> restricted there, as a second barrier."] The BeeScreens' ecosystem will
> consist of multiple applications.
>
> Is there a way to have a single login for all applications or another solution
> should be considered?

---

**Question:** BeeScreens will have several applications. Which sign-in setup
should this app be built for?

- Direct edu-ID, shared ID (Recommended): Each app registers with edu-ID using
  the same sector identifier, so users get the same `sub` everywhere; edu-ID's
  session gives one-click sign-in across apps. This plan, plus the registration
  note.
- Central sign-in service: A separate BeeScreens identity service (e.g. Keycloak
  or a Laravel Passport app) federates edu-ID; this app signs in through it with
  generic OIDC. Plan changes significantly and needs that service first.
- Direct now, decide later: Build direct edu-ID for this app only, without
  committing to a shared sector identifier yet.

**Answer:**

> What would be the benefits of using a central sign-in service such as
> Authentik? What are the limitations of the directu edu-ID, shared ID approach?

---

**Claude:**

> **What a central service such as Authentik would give you**
>
> - **One edu-ID registration.** Switch approves one client, and new BeeScreens
>   apps are registered in Authentik, under your control, with no Switch
>   approval each time.
> - **One place for access rules.** The allowed organizations, later roles and
>   groups (admins, editors), and per-app access ("this person may use app A,
>   not B") are set once instead of in each app's `.env` and code.
> - **One user directory.** You can see who has signed in, disable someone
>   everywhere at once, and audit sign-ins.
> - **Sign-out across apps.** Authentik coordinates it, instead of each app
>   registering front- or back-channel logout with Switch.
> - **Other sign-in methods.** Technical accounts, external partners without
>   edu-ID, or another identity provider can be added later without touching the
>   apps.
> - **Simpler apps.** Each app speaks standard OpenID Connect to one provider
>   and receives ready-made claims such as `groups`.
>
> **Costs of a central service**
>
> - **Another service to run.** You have to host, secure, update and back it up;
>   Authentik needs PostgreSQL and a worker.
> - **One point of failure.** If it is down, no app can sign anyone in.
> - **More setup now.** It must exist, be federated with edu-ID and be
>   configured before this app can sign anyone in, including during local
>   development.
> - **Less information per app.** Apps only see the claims Authentik passes on,
>   and edu-ID's per-client settings (such as which attributes are released)
>   apply to Authentik, not to each app.
>
> **Limits of direct edu-ID with a shared ID**
>
> - **Switch for every app.** Each new app needs its own Resource Registry
>   entry, approved by Switch (about two hours to propagate), plus its own
>   redirect and logout URIs.
> - **Rules repeated in each app.** The allowed organizations and any roles must
>   be configured and coded in each app and kept in sync.
> - **No central directory.** Revoking access means changing each app, or the
>   affiliation at the institution.
> - **Sign-out across apps is your work.** Back-channel logout must be
>   registered and handled in each app.
> - **Only edu-ID users.** A partner or a technical account without edu-ID can't
>   sign in.
> - **Shared ID needs care.** All clients must keep the same sector identifier
>   from the start. Changing it later changes every user's `sub` and breaks
>   account matching.
>
> **Rule of thumb:** direct edu-ID is simpler for two or three apps with the
> same, simple access rule. A central service pays off once you need roles or
> groups shared across apps, central user management, or users who don't have
> edu-ID.

**Question:** Given the comparison, which sign-in setup should this app be built
for?

- Direct edu-ID, shared ID: Current plan: this app talks to edu-ID itself, with
  a shared sector identifier noted for registration. Moving to a central service
  later is possible but changes user IDs, unless the central service keeps
  passing edu-ID's `sub`.
- Central service (Authentik): This app uses generic OpenID Connect against an
  Authentik instance federated with edu-ID; access rules move to Authentik. I'd
  add Authentik to the dev container (Docker Compose) and re-plan.
- Generic OIDC, edu-ID now: Build the app with a generic OIDC client pointed at
  edu-ID today, so switching to Authentik later is only a configuration change;
  the affiliation check stays in the app until then.

**Answer:**

> I want to be able to manage roles on the applications (e.g. moderators,
> administrators, etc.). One person might have some roles on one app, others on
> another. Does that change the previous statement?

---

**Question:** Where should roles be managed, and how should this app sign in?

- Authentik now: Plan this app against Authentik (federated with edu-ID): roles
  and access per app come from Authentik groups in a claim. Authentik runs in
  the dev container via Docker Compose. Larger plan; edu-ID setup happens in
  Authentik.
- Generic OIDC, Authentik later: Generic OpenID Connect client pointed at edu-ID
  now; affiliation check in the app; roles read from a configurable claim once
  Authentik exists. No roles until then.
- Direct edu-ID, roles in app: Current plan plus a roles table and an Artisan
  command to grant roles in this app; each app manages its own roles.

**Answer:**

> Is Authentik the right solution? Is there another simple solution that doesn't
> add much overhead?

---

**Claude:**

> Authentik works, but it isn't the lightest option for what you describe. You
> need per-app roles managed from one place, with edu-ID as the source of
> identities. Three options would add little overhead:
>
> **1. Zitadel: the closest fit for central role management**
>
> - **Built for your case:** each application is a "project" with its own roles
>   (moderator, administrator), and you grant a person roles project by project.
>   The roles arrive in the sign-in token, with no custom mappings to write.
> - **Low running cost:** it is a single Go binary plus PostgreSQL, or a hosted
>   cloud version if you'd rather not run anything.
> - **edu-ID:** it federates edu-ID as an external OpenID Connect provider.
> - **Compared with Authentik:** Authentik can do the same with groups and
>   property mappings, but you configure more by hand.
> - **Compared with Keycloak:** Keycloak does per-app ("client") roles natively
>   too, but it is heavier to run and administer.
>
> **2. No new service: roles in each app, shared code**
>
> - **How it works:** each app signs in directly with edu-ID, as in the current
>   plan, and stores its own roles. The sign-in and roles code, plus a small
>   admin page, go in an internal Composer package reused by every BeeScreens
>   app.
> - **Overhead:** none to run; everything stays in Laravel.
> - **Limit:** no single place to manage everyone. Each app has its own admin
>   page, and removing someone everywhere means visiting each app.
>
> **3. Avoid: lightweight brokers without role management**
>
> - **Examples:** Dex or Authelia are light, but neither gives you a convenient
>   way to manage per-app roles, so you would end up building that part anyway.
>
> **My recommendation**
>
> - **If one team will manage roles across several apps:** Zitadel, with each
>   app using a generic OpenID Connect client that reads the roles claim.
> - **If each app will have its own administrators:** option 2, and add a
>   central service later only if needed.
>
> In both cases, this app can use a generic OpenID Connect client, so changing
> provider later is a configuration change.

**Question:** Which approach should this app be planned for?

- Zitadel: Central sign-in and per-app roles in Zitadel (federated with edu-ID);
  this app uses generic OIDC and reads roles from the token. Zitadel added to
  the dev container via Docker Compose.
- Roles in each app: Direct edu-ID sign-in (current plan) plus roles stored in
  this app and an Artisan command to grant them; extract into a shared package
  when a second app arrives.
- Authentik: Same as Zitadel, but with Authentik groups mapped to a roles claim.

**Answer:**

> Can you give me more details on the "roles in each app" of edu-ID? It seems I
> could set users' permissions in edu-ID?

---

**Claude:**

> Mostly no. "Roles in each app" means the roles are stored in the app's own
> database, not in edu-ID. Edu-ID can carry a kind of permission, but not in a
> way you can manage day to day.
>
> **What edu-ID offers: shared attributes ("Managing Groups")**
>
> - **How it works:** a group is a yes/no property. A person is a member or not,
>   and edu-ID sends each membership to services as a value of the
>   `eduPersonEntitlement` claim. That value is a URI, for example something
>   like `urn:…:beescreens:app-a:moderator`.
> - **Groups need Switch:** groups are created by the Switch edu-ID team, under
>   an agreement you request at eduid@switch.ch. The documentation describes
>   organizations and registration platforms as the users of this tool.
> - **No admin screen:** members are added through a SCIM API, with credentials
>   Switch gives you. You would build the "assign a role" feature yourself,
>   calling that API. A web interface also exists for clients that have
>   credentials.
> - **Who can be a member:** people without an affiliation can be members too.
>
> So you could model each role as a group (app A moderator, app B
> administrator). Every new role would need Switch to create a group, and
> managing members would still need your own tooling. It is meant for things
> like "may use the library resources", not for app roles that change often.
>
> **What "roles in each app" means in practice**
>
> - **Sign-in:** edu-ID only answers "who is this person", plus their
>   affiliations for the allowed list.
> - **Storage:** each app keeps a `roles` table (or a column) linked to the
>   user's edu-ID identifier.
> - **Management:** an Artisan command grants the first administrator, for
>   example `php artisan user:grant-role alice@heig-vd.ch administrator`.
>   Administrators then manage other people's roles from a small admin page.
> - **Changes take effect immediately,** with no Switch involvement and no extra
>   service.
> - **Shared code:** later, the sign-in and roles code can move into a shared
>   Composer package for every BeeScreens app.
>
> The limit stays the same: there is no single place to see or change one
> person's roles across all apps. That is the only thing a central service like
> Zitadel adds.

**Question:** With that clarified, which approach should this app be planned
for?

- Roles in each app: Direct edu-ID sign-in (allowed organizations) plus roles
  stored in this app, granted with an Artisan command; an admin page can come
  later. Shared package when a second app arrives.
- Sign-in only for now: Direct edu-ID sign-in as in the current plan, without
  roles; decide on roles (app vs Zitadel) when the first role is actually
  needed.
- Zitadel: Central sign-in and per-app roles in Zitadel federated with edu-ID;
  this app uses generic OIDC.

**Answer:**

> Do not limit to allowed organizations. Everyone with a edu-ID account can log
> in and roles are managed in the app with an Artisan command.

## Final plan

<!-- final-plan -->

# Sign in with Switch edu-ID only, with roles managed in the app

## Context

The app must use Switch edu-ID (OpenID Connect) as its only way to sign in,
replacing Laravel's username/password authentication. Today there are no sign-in
pages, only the default `users` table (with `password`, `remember_token`), the
`password_reset_tokens` table and the password broker config. BeeScreens will
have several applications, each with its own roles (a person may be moderator in
one app and administrator in another).

Decisions taken:

- **Who may sign in:** anyone with a Switch edu-ID account. The account is
  created on first sign-in.
- **Roles:** stored in this app, granted and revoked with Artisan commands (no
  admin page yet). Switch's group/entitlement feature was ruled out (groups
  created by Switch, managed through SCIM, not suited to app roles); a central
  service (Zitadel, Authentik) was not chosen for now.
- **Sign-out:** sign out of the app, then end the edu-ID session.
- **Database:** edit the initial users migration (the app is not deployed); the
  local database needs `php artisan migrate:fresh`.
- **Credentials:** none yet: `.env.example` placeholders, fakes in tests, and
  the registration details below.

Facts from Switch's documentation and discovery document
(`https://login.eduid.ch/.well-known/openid-configuration`):

- Recommended scopes: `openid` with `https://eduid.ch/scope/userinfo.read`,
  which releases the claims configured in the Resource Registry (here name and
  email) on the userinfo endpoint; they are not guaranteed, so name and email
  may be missing.
- `sub` is pairwise by default, derived from the sector
  (`sector_identifier_uri`): it is the user key.
- PKCE is recommended for confidential clients too.
- Logout: `end_session_endpoint` with `id_token_hint`, `client_id` and
  `post_logout_redirect_uri` (must be registered). The user then sees edu-ID's
  sign-out status page, which calls our URI in an iframe rather than redirecting
  back.
- Test environment: `login.test.eduid.ch`, test accounts at `test.eduid.ch`.

## Packages (new dependencies)

- `laravel/socialite` (first-party, 5.33) and `socialiteproviders/eduid` (4.0,
  for Switch edu-ID: authorize/token/userinfo endpoints, test IdP option, keeps
  the `id_token`), with `socialiteproviders/manager` (4.10, supports Laravel
  13).
- Installed as with laravel-lang: lock only first
  (`--no-install --no-scripts --no-plugins`), compare new packages' lock
  references with their GitHub tags, review the service providers, then install
  and run `composer audit`. **Stop and report if anything is suspicious.**

## Steps

1. **Configuration**
    - `config/services.php`: `eduid` with `client_id`, `client_secret`,
      `redirect`, `use_test_idp` (bool).
    - `.env.example`: `EDUID_CLIENT_ID=`, `EDUID_CLIENT_SECRET=`,
      `EDUID_REDIRECT_URI="${APP_URL}/auth/eduid/callback"`,
      `EDUID_USE_TEST_IDP=true`.
    - `app/Providers/AppServiceProvider.php`: register the provider's
      `SocialiteWasCalled` listener (class name checked in the installed
      package).
    - `config/auth.php`: remove the password broker (`defaults.passwords`,
      `passwords`) and `password_timeout`.

2. **Database and models**
    - `database/migrations/0001_01_01_000000_create_users_table.php`: `users`
      becomes `id`, `eduid_id` (string, unique), `name` (nullable), `email`
      (nullable, not unique: edu-ID does not guarantee it), timestamps. Drop
      `password_reset_tokens`; keep `sessions`. Add `user_roles` (`user_id`
      foreign key cascading on delete, `role` string, unique pair, timestamps).
    - `app/Enums/Role.php`: `Administrator = 'administrator'`,
      `Moderator = 'moderator'` (TitleCase keys, like `Locale`).
    - `app/Models/User.php`: fillable `eduid_id`, `name`, `email`; no password
      cast or hidden attributes. Roles methods: `hasRole(Role)`,
      `grantRole(Role)` (idempotent), `revokeRole(Role)`,
      `roles(): Collection<Role>`, backed by a `HasMany` to a small `UserRole`
      model (`make:model UserRole`, `role` cast to `Role`).
    - `database/factories/UserFactory.php`: `eduid_id` from `fake()->uuid()`, no
      password, remember token or `unverified` state; a `withRole(Role)` state.
      Check `DatabaseSeeder` still works.

3. **Controller** `app/Http/Controllers/EduIdController.php`
   (`make:controller`):
    - `redirect()`:
      `Socialite::driver('eduid')->scopes(['https://eduid.ch/scope/userinfo.read'])->enablePKCE()->redirect()`.
    - `callback()`: get the user; on `InvalidStateException` or a provider error
      (such as a cancelled sign-in), back home with an error message. Otherwise
      `User::updateOrCreate(['eduid_id' => sub], [name, email])`,
      `Auth::login()`, regenerate the session, keep the `id_token` in the
      session for sign-out, redirect to the intended page or home.
    - `logout()`: read the `id_token`, `Auth::logout()`, invalidate the session,
      regenerate the token, then redirect to edu-ID's `end_session_endpoint`
      (production or test, from the same config) with `id_token_hint`,
      `client_id` and `post_logout_redirect_uri` (home).

4. **Routes** `routes/web.php`: `GET /auth/eduid` named `login` (Laravel's
   `auth` middleware redirects there) and `GET /auth/eduid/callback`, both
   `guest`; `POST /logout` named `logout`, `auth`.

5. **Artisan commands** (`make:command`), users identified by ID or email (an
   email shared by several users is refused, asking for the ID); unknown users
   and roles give a clear error and a failure exit code; roles offered as
   choices from the enum:
    - `user:list`: table of ID, name, email, roles.
    - `user:grant-role {user} {role}` and `user:revoke-role {user} {role}`.
    - A user must have signed in once before roles can be granted.

6. **Interface**
    - `resources/views/layouts/app.blade.php`, next to the two switchers: for
      guests, a `flux:button` "Sign in with Switch edu-ID"; for signed-in users,
      a `flux:dropdown` with `flux:profile` (name, or email if no name) and a
      sign-out item in a POST form with `@csrf`.
    - A `flux:callout` in the layout for the error message flashed by the
      controller.
    - Translations in `lang/{en,fr}/ui.php` under `common.auth`: sign in, sign
      out, failed or cancelled sign-in. Command output stays in English
      (console, not interface).

7. **Tests** (Pest, Socialite mocked with Mockery; no network):
    - `EduIdLoginTest`: sign-in redirects to edu-ID with the userinfo scope and
      PKCE; a new user is created and signed in; an existing user (same
      `eduid_id`) is updated, not duplicated; missing name/email is accepted; an
      invalid state or provider error is handled; signed-in users can't reach
      the sign-in routes.
    - `EduIdLogoutTest`: sign-out requires POST and authentication, signs out,
      and redirects to the end-session URL with the expected parameters
      (production and test IdP).
    - `UserRoleCommandsTest`: grant and revoke by ID and by email; granting
      twice keeps one role; ambiguous email, unknown user and unknown role fail;
      `user:list` shows roles.
    - `HomePageTest`: guests see the sign-in button; signed-in users see their
      name and the sign-out button.

8. Formatting: `composer format` (Pint with Blade support), `npm run build`,
   `php artisan migrate:fresh`.

No commit unless requested.

## To register with Switch (Resource Registry, `rr.aai.switch.ch`)

- OpenID Connect resource, approving organization "Switch edu-ID [Test]" first,
  your organization for production.
- Redirect URI: `<APP_URL>/auth/eduid/callback`; post-logout redirect URI
  (Service Location): `<APP_URL>/`.
- Scopes: `openid profile email https://eduid.ch/scope/userinfo.read`; required
  attributes: name, email.
- **For BeeScreens' other apps:** use the same `sector_identifier_uri` for every
  client from the start, so a person gets the same `sub` in every app (changing
  it later changes every user's identifier). It also keeps a later move to a
  central service possible.

## Verification

- `php artisan test --compact`, `composer audit`, `npm run build`
- `php artisan route:list --except-vendor` shows the three routes;
  `php artisan list user` shows the commands
- `grep -rn password app config database resources routes` finds no password
  authentication left (except framework-published translations)
- Once credentials exist (user): sign in with a test account, grant a role with
  `user:grant-role`, check `user:list`, sign out

## Outcome

<!-- outcome -->

> Sign-in now works only through Switch edu-ID, and roles are managed in the app
> with Artisan commands. It's covered by tests with Socialite faked, but it
> hasn't run against the real edu-ID yet because there are no client
> credentials. All 49 tests pass, the build succeeds and the database migrates
> from scratch.
>
> **Sign-in and sign-out**
>
> - **Routes:** `GET /auth/eduid` (named `login`), `GET /auth/eduid/callback`,
>   and `POST /logout`, handled by
>   [EduIdController.php](app/Http/Controllers/EduIdController.php).
> - **Sign-in:** it uses PKCE and asks for the
>   `https://eduid.ch/scope/userinfo.read` scope. The account is created on
>   first sign-in and matched afterwards by edu-ID's `sub`, never by email. Name
>   and email are refreshed at each sign-in and may be missing.
> - **Errors:** a cancelled sign-in, a forged state or a failure reaching edu-ID
>   brings the user back home with a red message.
> - **Sign-out:** it signs out of the app, then sends the user to edu-ID's
>   end-session page. Edu-ID shows its own "signed out" page there rather than
>   returning to the app.
> - **Interface:** guests see "Sign in with Switch edu-ID" in the header;
>   signed-in users see their name with a sign-out item. The labels are
>   translated.
>
> **Passwords removed**
>
> - **Database:** the users table has `eduid_id`, `name`, `email` and
>   timestamps, and the `password_reset_tokens` table is gone. Roles are in a
>   new `user_roles` table.
> - **Config:** the password broker and the password timeout are removed from
>   [config/auth.php](config/auth.php).
>
> **Roles**
>
> - **Roles available:** `administrator` and `moderator`, in
>   [Role.php](app/Enums/Role.php).
> - **Commands:** `php artisan user:list`,
>   `user:grant-role <id-or-email> <role>` and `user:revoke-role`. If you leave
>   out the role, the command asks for it. A person must sign in once before you
>   can grant them a role. If several users share an email, the command asks for
>   the ID.
> - **In code:** `$user->hasRole(Role::Moderator)`. Nothing uses roles yet.
>
> **Packages**
>
> - **Added:** `laravel/socialite`, `socialiteproviders/eduid` and 5
>   dependencies.
> - **Checks:** all 7 locked commits match their GitHub tags. I installed with
>   scripts disabled first and reviewed the code that runs automatically, and
>   `composer audit` reports no advisories. `socialiteproviders/eduid` hasn't
>   had a release since August 2024, but it's small and uses the current
>   endpoints.
>
> **Changes to existing files you should know about**
>
> - **Your uncommitted layout edits:** they had broken `HomePageTest` before my
>   changes, because the description tag now closes with `/>`. I made that
>   assertion work with either style, and kept your formatting.
> - **Database reset in tests:** `RefreshDatabase` is now on for all feature
>   tests in [tests/Pest.php](tests/Pest.php).
> - **Local database:** I ran `migrate:fresh`, so it was reset.
> - **Your `.env`:** it doesn't have the new `EDUID_*` variables yet. Copy them
>   from [.env.example](.env.example).
>
> **To register in the Switch Resource Registry**
>
> - Approving organization "Switch edu-ID [Test]" first, with
>   `EDUID_USE_TEST_IDP=true`.
> - Redirect URI `<APP_URL>/auth/eduid/callback`, and `<APP_URL>/` as the
>   post-logout URI.
> - Name and email marked as required attributes.
> - The same `sector_identifier_uri` for every BeeScreens app from the start, so
>   a person gets the same `sub` in every app.
>
> Once you have credentials, please test a real sign-in, granting a role, and
> sign-out.
>
> Nothing is committed.
