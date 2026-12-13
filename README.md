# media-player

## Database

The application uses the MariaDB database of the `mariadb` service in
`compose.yaml`. `composer dev` starts it, with phpMyAdmin on
[http://localhost:9090](http://localhost:9090). The tests use a separate
`testing` database on the same server, created when the database volume is first
initialized.

If your database volume was created before the `testing` database was added,
recreate it once (this deletes the local data):

```bash
docker compose down --volumes mariadb
docker compose up --detach --wait mariadb
php artisan migrate:fresh --seed --seeder=DevelopmentSeeder
```

## Sign-in

Users sign in on the `/login` page with [Switch edu-ID](https://eduid.ch) or
[GitHub](https://github.com). Each identity is its own account: signing in with
GitHub and with edu-ID, even with the same email, creates two separate accounts.
`php artisan user:list` shows which service each account signs in with.

## Sign-in with Switch edu-ID

Each environment needs its own OpenID Connect client, registered in the
[Switch Resource Registry](https://rr.aai.switch.ch): one on the edu-ID test
platform for local development, one on the production platform for the
production environment.

The application uses the authorization code flow with PKCE and sends its client
secret in the token request body (`client_secret_post`).

### Local development

1. Sign in to the [Resource Registry](https://rr.aai.switch.ch) (choose **Switch
   edu-ID** if your organization is not listed), go to **Resources**, choose
   **Add a Resource Description**, then **OpenID Connect resource**. Select the
   first item in the list to start the configuration.
2. Basic Resource Information:
   - Client ID: `beescreens_media_player_test`.
   - Application flavor :
     `Server-based web application, acting as confidential client`.
   - Sector identifier URI: `https://beescreens.ch`.
   - Offline Access: `unchecked`.
   - Approving Organization: `Switch edu-ID [Test] (test.eduid.ch, AAI Test)`.
   - Name: `BeeScreens Media Player (test)`.
   - Description: `BeeScreens Media Player test environment.`.
   - Public: `unchecked`.
   - Home URL: `http://localhost:8000` (your `APP_URL`).
   - Valid from: `2026-11-26 00:00 UTC`.
   - Valid until: `unset`.
3. Descriptive Information:
   - Optional, fill as desired.
4. Contacts:
   - Support contact: your name and email address.
   - Technical contact: your name and email address.
   - Administrative contact: your name and email address.
5. Service Locations:
   - `redirect_uris`: `http://localhost:8000/auth/eduid/callback` (your
     `APP_URL` followed by `/auth/eduid/callback`).
   - `post_logout_redirect_uris`: `http://localhost:8000` (your `APP_URL`).
6. Certificates and Credentials:
   - Credential Type : `Shared client secret`.
   - Shared client secret: `Generate a new shared secret` (copy it for later
     use).
   - Token Endpoint Method:
     `Client Secret Post: Client uses the HTTP POST parameters`.
7. Requested Attributes and Claims:
   - E-mail (`email / email_verified`): `Required`.
   - Given name (`given_name`): `Required`.
   - Surname (`family_name`):
     `Desired - To display the fullname of the person.`.
8. Intended Audience and Expert Settings:
   - REFEDS Multifactor Authentication Login: `unchecked`.
   - Access Token Type: `unchecked`.
   - Default Intended Audience: all set to `included`.
   - Personal Identities: `included`.
   - Identity Selection:
     `Default: Ask if personal or an affiliation identity should be used`.
9. Submit the description for approval. Changes take about two hours to reach
   edu-ID after approval.
10. Update the required environment variables in `.env`.
11. Run `php artisan config:clear`, open the application and sign in with your
    test account.
12. Make yourself an administrator (you must have signed in once):

    ```bash
    php artisan user:list
    php artisan user:grant-admin <id-or-email>
    ```

To test the sign-in flow, you can use or create a test account on the edu-ID
test platform ([https://test.eduid.ch](https://test.eduid.ch)). The test
platform is separate from the production platform, so you cannot use your
production account there.

### Production environment

Add another OpenID Connect resource in the
[Resource Registry](https://rr.aai.switch.ch), as described above, but with the
following differences:

- Client ID: `beescreens_media_player`.
- Approving Organization: `Switch edu-ID (eduid.ch, SWITCHaai)`.
- Name: `BeeScreens Media Player`.
- Description: `BeeScreens Media Player production environment.`.
- Home URL: `https://<your-domain>`.
- Service Locations:
  - `redirect_uris`: `https://<your-domain>/auth/eduid/callback`.
  - `post_logout_redirect_uris`: `https://<your-domain>`.

## Sign-in with GitHub

Each environment needs its own GitHub OAuth App, because an OAuth App has a
single callback URL.

1. On GitHub, go to **Settings** > **Developer settings** > **OAuth Apps** (or
   the same page in your organization's settings) and choose **New OAuth App**.
2. Fill in the form:
   - Application name: `BeeScreens Media Player (test)` (or
     `BeeScreens Media Player` in production).
   - Homepage URL: `http://localhost:8000` (your `APP_URL`).
   - Application description: `BeeScreens Media Player test environment.` (or
     `BeeScreens Media Player production environment.` in production).
   - Redirect URI: `http://localhost:8000/auth/github/callback` (your `APP_URL`
     followed by `/auth/github/callback`).
   - Enable Device Flow: `unchecked`.
   - Expire user access tokens: `checked`.
3. Choose **Register application**, then **Generate a new client secret**.
4. Set `GITHUB_CLIENT_ID` and `GITHUB_CLIENT_SECRET` in `.env`.
5. Run `php artisan config:clear`, open the application and sign in with GitHub.

GitHub offers no way to end its own session, so signing out only ends the
session in the application.

## Debugging PHP

The development container includes Xdebug and the
[PHP Debug](https://marketplace.visualstudio.com/items?itemName=xdebug.php-debug)
extension. Xdebug only starts when triggered, so regular PHP commands are not
affected.

### Debug a command or a web request

1. Set a breakpoint by clicking to the left of a line number.
2. Open **Run and Debug** (`Ctrl+Shift+D`, or `Cmd+Shift+D` on macOS), select
   **Listen for Xdebug**, and press `F5`.
3. Trigger Xdebug:

   - For a command, set the `XDEBUG_TRIGGER` environment variable:

     ```bash
     XDEBUG_TRIGGER=1 php script.php
     ```

   - For a web request, add `XDEBUG_TRIGGER` to the URL:

     ```text
     http://localhost:8000/?XDEBUG_TRIGGER=1
     ```

### Debug the current file

Open a standalone PHP file, select **Debug current PHP file** in **Run and
Debug**, and press `F5`. No trigger is needed.

### Troubleshooting

If `Could not connect to debugging client` is displayed, Xdebug was triggered
but nothing is listening. Start **Listen for Xdebug** first.

## Code review with Claude

The [Claude Code Review](.github/workflows/code-review.yaml) workflow asks
Claude to review a pull request and post its findings as inline comments. Claude
only comments: it cannot commit, approve or merge, so humans stay in charge of
approving and merging pull requests.

### Setup

1. With a Claude Pro, Max, Team or Enterprise account, run `claude setup-token`
   and copy the token. Reviews use that account's plan usage.
2. On GitHub, go to the repository's **Settings** > **Secrets and variables** >
   **Actions** and add the repository secret `CLAUDE_CODE_OAUTH_TOKEN` with the
   token.
3. Install the [Claude GitHub App](https://github.com/apps/claude) on the
   repository (an organization owner has to do it). Claude posts its comments as
   `claude[bot]`.
4. In **Issues** > **Labels**, create the labels `claude-effort:low`,
   `claude-effort:medium`, `claude-effort:high`, `claude-effort:xhigh` and
   `claude-effort:max`.

When the token expires, the workflow fails to authenticate: run
`claude setup-token` again and replace the secret.

### Usage

1. Open the pull request as a draft.
2. Optionally, add a `claude-effort:*` label to choose the effort of the review.
   Without one, Claude Code's default effort is used.
3. Choose **Ready for review**: Claude reviews the pull request.

To ask for another review, for example after pushing fixes, choose **Re-run
jobs** on the **Review with Claude** check (up to 30 days after its first run),
or choose **Convert to draft**, then **Ready for review**. Both review the
latest commits with the current label.

A pull request opened directly as ready for review is only reviewed once
converted to draft and marked as ready for review again.
