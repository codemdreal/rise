# FB App Warmup (RISE plugin)

Manage **many** Meta (Facebook) apps — 10, 20, 40+ — and make the
**first/primary Graph API call** for every selected permission of each
app. After an app's App ID + App Secret are added, permissions become
available about **24 hours after the first API call** that exercises
them; this tool makes those first calls and records exactly when each
one happened, so the 24h clock start is visible per permission.

Admin only: **Settings → Plugins → FB App Warmup**.

## How to use

1. **Install + Activate** the plugin (Settings → Plugins, purchase code
   blank).
2. For **each** Meta app (developers.facebook.com):
   - Add **Facebook Login** to the app.
   - Facebook Login → Settings → **Valid OAuth Redirect URIs**: paste
     the URI shown on the warmup page
     (`https://<your-crm>/fb_warmup/callback`) — the same URI for every
     app.
   - Copy **App ID + App Secret** from Settings → Basic.
3. In the CRM, **Add app**: name, App ID, App Secret, tick the
   permissions you need (or Select all). Repeat for every app.
4. Open an app → **Step 1: Connect Facebook account**. This requests
   exactly the selected permissions from your Facebook account, stores
   the user token encrypted (never displayed), then automatically makes
   the first calls.
5. **Step 2: Make first calls** re-runs anytime. **Run all apps** on
   the list page warms every app in one go.

## What each run does

- Gets an **app access token** (`client_credentials`) and calls
  `/{app-id}`, `/{app-id}/roles`, `/{app-id}/subscriptions`.
- For every selected permission, calls its mapped read endpoint with
  the **connected user token** (`/me`, `/me/accounts`,
  `/me/adaccounts`, `/me/businesses`, …). Most permissions only
  register after a user-token call — that is why the connect step
  exists. Without a connection those rows are recorded as *skipped*.
- Every result is stored: time, permission, endpoint, token type,
  HTTP status, success/error message. Secrets and tokens are redacted
  from all messages and never logged. The app page shows a
  "first call <time>" badge per permission; the list shows
  permissions selected / first calls made / last run per app.

## Notes and limits

- First calls are **read-only**; nothing is posted or changed on
  Facebook.
- Permissions still need Meta **App Review** for use with other
  people's accounts — warmup starts the availability clock, it does
  not replace review. The connected account should be an admin/tester
  of each app while it is in development mode.
- Deprecated permissions are not offered: `publish_to_groups` and
  `groups_access_member_info` were withdrawn by Meta.
- Changing an app's App ID disconnects its Facebook account (the token
  belongs to the old app). Deleting an app deletes its call history.
- Tables: `fb_warmup_apps`, `fb_warmup_calls` (prefixed). Uninstall
  drops only these. Language files ship for all 12 RISE locales.

## Tests

`php plugins/FbAppWarmup/tests/run_tests.php` — catalogue validity,
endpoint mapping, dialog URL, redaction and mocked-response parsing.
