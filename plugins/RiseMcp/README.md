# Rise MCP

Model Context Protocol (MCP) server plugin for Rise CRM, by DIGI5 LTD.
Lets an AI client (ChatGPT, Claude, Gemini, Claude Code, Cursor, …)
read and — with write permission — update CRM data through one endpoint:

```
https://your-rise-domain/mcp
```

**No token to create or copy.** Paste that URL into your AI client as a
custom connector, sign in to Rise, and approve the consent screen
(OAuth 2.1 with PKCE, dynamic client registration and rotating refresh
tokens). Manual bearer tokens remain as a fallback for clients without
OAuth support.

Works with clean URLs (`/mcp`) and with the `index.php` prefix
(`/index.php/mcp`).

## Install / activate

1. Deploy the code (the plugin lives in `plugins/RiseMcp/`).
2. In Rise, go to **Settings → Plugins**, install **Rise MCP** if it is
   listed as not installed, then **Activate** it. Activation creates the
   plugin tables (with your table prefix); upgrades add new tables
   automatically on first use, no reinstall needed.
3. Connect your AI client with the URL below — that's it. Connected apps
   are listed in **Settings → Rise MCP**, where you can disconnect them.

## Access control (important)

- **Administrators only.** Staff who are not admins, and clients, can
  never use MCP — the settings page and the endpoint both enforce this.
- Each connection/token is **bound to one admin account** and is
  re-checked on every request: if that account stops being an active
  administrator (demoted, disabled, deleted), access stops immediately.
  Only administrators can approve the OAuth consent screen.
- **Scope per connection:** choose `read` or `read_write` on the consent
  screen. Read connections can only call read tools (write tools are
  hidden from them); read_write can also create and update. There are
  no delete tools.
- **Optional allowlist:** in Settings → Rise MCP you can restrict MCP
  to specific administrators. Empty selection = all administrators.
- OAuth access tokens expire after 1 hour and refresh automatically
  (refresh tokens rotate on every use, 30-day lifetime). Disconnect an
  app in Settings → Rise MCP to revoke it instantly. Manual tokens are
  shown **once** at creation. All secrets are stored SHA-256 hashed.
  120 requests/minute per token.
- Every tool call is **audit-logged** (tool, arguments summary with
  secrets redacted, result, IP) and visible in the settings page.

## Connect an AI client

You only need the endpoint URL: `https://your-rise-domain/mcp`

**ChatGPT** (Developer mode): Settings → Apps & Connectors → Advanced
settings → enable Developer mode, then Create a connector, paste the
URL, choose OAuth authentication, and approve the Rise consent screen.

**Claude**: Settings → Connectors → Add custom connector, paste the
URL, connect, and approve the Rise consent screen.

**Gemini**: add a custom MCP server/connector with the URL (where your
Gemini plan/workspace supports custom MCP connectors), then sign in and
approve.

In every case you will be sent to your Rise sign-in (if not already
signed in) and then to a consent screen showing the app name and a
read vs read+write choice. Approve, and the client is connected — no
token to copy. Discovery is automatic via
`/.well-known/oauth-protected-resource` and
`/.well-known/oauth-authorization-server`.

### Fallback: manual bearer token

For clients without OAuth (e.g. scripts), create a token in
**Settings → Rise MCP → Manual tokens** and send it as a header:

```bash
claude mcp add --transport http rise https://your-rise-domain/mcp \
  --header "Authorization: Bearer rise_mcp_YOUR_TOKEN"
```

Generic MCP client JSON:

```json
{
  "mcpServers": {
    "rise": {
      "type": "http",
      "url": "https://your-rise-domain/mcp",
      "headers": { "Authorization": "Bearer rise_mcp_YOUR_TOKEN" }
    }
  }
}
```

## Tools

Read: `dashboard_stats`, `global_search`, `team_members_list`,
`team_member_get`, `roles_list`,
`error_logs_list`, `error_log_read` (tail of `writable/logs`, max 500
lines, secrets redacted — for debugging through MCP),
`projects_list`, `project_get`, `tasks_list`, `task_get`,
`clients_list`, `client_get`, `leads_list`, `lead_get`,
`invoices_list`, `invoice_get` (includes line items),
`tickets_list`, `ticket_get` (includes comments).

Write (read_write tokens only): `project_create`, `project_update`,
`task_create`, `task_update`, `client_create`, `client_update`,
`lead_create`, `lead_update`, `invoice_create` (accepts `items:
[{title, quantity, rate}]`), `invoice_update`, `ticket_create`,
`ticket_update`, `ticket_reply`, `team_member_create`,
`team_member_invite` (24-hour signup invitation email),
`team_member_update`, `team_member_deactivate` and
`team_member_delete` (both require `confirm=true`; delete is the
UI soft delete, passwords are hashed and never returned).

Lists accept `search`, `limit` (max 100) and `offset`.

## Security notes

- Treat a read_write connection like admin access; choose read-only on
  the consent screen where possible.
- Serve Rise over HTTPS only — tokens travel in headers.
- Review connected apps and the audit log in Settings → Rise MCP
  regularly; disconnect apps you no longer recognise.
- Deactivating the plugin keeps tokens/audit data; uninstalling drops
  the plugin tables.

## Development

`php plugins/RiseMcp/tests/run_tests.php` runs the standalone dispatch /
auth / scope / OAuth test harness (no database needed).

## v1.2.0 — Project Pipeline + Brainstorming tools

18 new tools (66 total): pipeline_list/get/create/update/delete/restore,
pipeline_item_list/create/update/delete, pipeline_convert_feature,
pipeline_convert_task, brainstorm_board_list/get/create/update/delete/restore
(board content = Excalidraw elements JSON). Deletes are soft and restorable
and require confirm=true. Admin-only OAuth unchanged.
