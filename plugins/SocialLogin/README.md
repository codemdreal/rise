# Social Login plugin for RISE

Adds **Login with Google** and **Login with Facebook** buttons to the
sign-in page (OAuth2 authorization-code flow, server-side, no external
libraries). A button only appears when that provider is enabled and
configured in **Settings → Plugins → Social Login** (admin only).

## How sign-in works

1. User clicks a button → redirected to Google/Facebook with a CSRF
   `state` stored in the session (single-use, constant-time compared).
2. Provider redirects back to `/social_login/<provider>/callback`.
3. The plugin exchanges the code server-side and reads the profile.
   Google emails must be `email_verified`.
4. The verified email is matched against RISE users
   (`status = active`, not deleted, login not disabled):
   - **Exactly one match** → signed in (session regenerated).
   - **Multiple matches** → refused; use password sign-in.
   - **No match** → refused with "No account found for this email. Ask
     your administrator." — unless the admin enabled **Allow new
     users**, in which case an account is auto-created (client +
     primary contact by default, or staff; random unusable password).
5. Optional **allowed email domains** list restricts which domains may
   use social login at all.

Client ID/Secret are stored in the plugin table
`social_login_settings`, shown masked in settings, and never echoed
back in full. Successful links are recorded in `social_login_links`.
Uninstalling the plugin drops both tables.

## Setup: Google

1. [Google Cloud Console](https://console.cloud.google.com/) → APIs &
   Services → OAuth consent screen: External, app name, support email.
2. Credentials → Create credentials → OAuth client ID → Web application.
3. Under **Authorized redirect URIs** add exactly:
   `https://YOUR-DOMAIN/social_login/google/callback`
   (the settings page shows your exact URI — copy from there).
4. Copy the **Client ID** and **Client Secret** into
   Settings → Plugins → Social Login, enable Google, save.

## Setup: Facebook

1. [Meta for Developers](https://developers.facebook.com/apps/) →
   Create App → type **Consumer**.
2. Add the **Facebook Login** product → Settings → paste into
   **Valid OAuth Redirect URIs** exactly:
   `https://YOUR-DOMAIN/social_login/facebook/callback`
   (the settings page shows your exact URI — copy from there).
3. Settings → Basic: copy **App ID** and **App Secret** into
   Settings → Plugins → Social Login, enable Facebook, save.
4. Switch the Meta app to **Live** mode (top of the app dashboard),
   otherwise only app admins/testers can log in. The `email`
   permission is available by default for Facebook Login; users who
   decline email permission cannot sign in this way.

## Notes

- HTTPS is required by both providers for redirect URIs.
- The email on the Google/Facebook account must match the RISE
  account email exactly.
- Tests: `php plugins/SocialLogin/tests/run_tests.php`

## Connect step (second step after signup/signin)

After joining by invitation or signing in with a password, a user with no
connected Google/Facebook account is sent to `/social_login/connect` before
the dashboard (gate via `app_hook_before_app_access`; AJAX, non-GET, the
connect flow, settings and sign-out are exempt). The connected provider
email must match the account email — a mismatch is refused naming both
emails. Once connected, future social login matches the linked provider
account first, then email. Admin toggle: Settings → Social Login →
"Require connecting Google/Facebook before the dashboard" (default on;
off shows "Skip for now"). Connected accounts can also be managed from
My preferences → Connect your account.
