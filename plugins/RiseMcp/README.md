# Rise MCP

Model Context Protocol (MCP) server plugin for Rise CRM, by DIGI5 LTD.
Lets an AI client (Claude Code, Claude, ChatGPT developer mode, Cursor, …)
read and — with a write token — update CRM data through one endpoint:

```
POST https://your-rise-domain/mcp
Authorization: Bearer rise_mcp_…
```

Works with clean URLs (`/mcp`) and with the `index.php` prefix
(`/index.php/mcp`).

## Install / activate

1. Deploy the code (the plugin lives in `plugins/RiseMcp/`).
2. In Rise, go to **Settings → Plugins**, install **Rise MCP** if it is
   listed as not installed, then **Activate** it. Activation creates the
   `mcp_tokens` and `mcp_audit_log` tables (with your table prefix).
3. Open **Settings → Rise MCP** (or `/mcp_settings`) and create a token.

## Access control (important)

- **Administrators only.** Staff who are not admins, and clients, can
  never use MCP — the settings page and the endpoint both enforce this.
- Each token is **bound to one admin account** and is re-checked on
  every request: if that account stops being an active administrator
  (demoted, disabled, deleted), the token stops working immediately.
- **Scope per token:** `read` tokens can only call read tools (write
  tools are hidden from them); `read_write` tokens can also create and
  update. There are no delete tools.
- **Optional allowlist:** in Settings → Rise MCP you can restrict MCP
  to specific administrators. Empty selection = all administrators.
- Tokens are shown **once** at creation and stored SHA-256 hashed.
  Optional expiry, revoke any time, 120 requests/minute per token.
- Every tool call is **audit-logged** (tool, arguments summary with
  secrets redacted, result, IP) and visible in the settings page.

## Connect an AI client

Claude Code:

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
`projects_list`, `project_get`, `tasks_list`, `task_get`,
`clients_list`, `client_get`, `leads_list`, `lead_get`,
`invoices_list`, `invoice_get` (includes line items),
`tickets_list`, `ticket_get` (includes comments).

Write (read_write tokens only): `project_create`, `project_update`,
`task_create`, `task_update`, `client_create`, `client_update`,
`lead_create`, `lead_update`, `invoice_create` (accepts `items:
[{title, quantity, rate}]`), `invoice_update`, `ticket_create`,
`ticket_update`, `ticket_reply`.

Lists accept `search`, `limit` (max 100) and `offset`.

## Security notes

- Treat a read_write token like an admin password; prefer read tokens
  and short expiries where possible.
- Serve Rise over HTTPS only — the token travels in a header.
- Review the audit log in Settings → Rise MCP regularly; revoke tokens
  you no longer recognise.
- Deactivating the plugin keeps tokens/audit data; uninstalling drops
  the plugin tables.

## Development

`php plugins/RiseMcp/tests/run_tests.php` runs the standalone dispatch /
auth / scope test harness (no database needed).
