# media-player

## Sign-in with Switch edu-ID

Users sign in with [Switch edu-ID](https://eduid.ch) only. Each environment
needs its own OpenID Connect client, registered in the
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
12. Give yourself a role (you must have signed in once):

    ```bash
    php artisan user:list
    php artisan user:set-role <id-or-email> administrator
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
