# Passkey Plugin for RISE CRM

Passwordless WebAuthn sign-in: fingerprint, face, or device PIN.

- Register/manage: My preferences → Passkeys (`/passkey/manage`) — add, rename, delete.
- Sign in: "Sign in with a passkey" button on the sign-in page (discoverable credentials).
- Admin: Settings → Plugins → Passkey (`/passkey_settings`) — enable/disable, require user verification.
- Security: server-side challenge (single-use, 5 min), origin + rpIdHash checks, ES256/RS256 signature verification, sign-count clone detection, attestation `none`/packed-self.
- 12 locales. Custom in-app popups/toasts (no browser alert/confirm).
- Tables: `passkey_credentials`, `passkey_settings` (prefixed). Uninstall drops them.

Activate in Settings → Plugins → Passkey → Activate. HTTPS required (WebAuthn).
