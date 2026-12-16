# Rise REST API

REST API v1 plugin for Rise CRM, for mobile/app clients. Author: DIGI5 LTD.

## Install / activate

1. Settings → Plugins → **Rise REST API** → Install, then Activate.
2. Settings → Plugins → **Rise REST API** (settings page): confirm the API is
   enabled and set the token expiry (default 30 days).

Activation creates `{prefix}rest_api_tokens` and `{prefix}rest_api_audit_log`
(idempotent; tables are also created lazily on first API call). Uninstall
drops both tables and the plugin settings.

## Auth

```
POST /api/v1/auth/login   {email, password, device_name?}
→ {data: {token: "rise_api_…", token_type: "Bearer", expires_at, user: {…}}}
```

Send `Authorization: Bearer rise_api_…` on every other call. Only the
SHA-256 hash of the token is stored. `POST /api/v1/auth/logout` revokes the
current token; `GET /api/v1/auth/me` returns the current user. Staff and
client users can both sign in (client login respects RISE's
`disable_client_login` setting and deleted-client check). Login is rate
limited to 10 attempts/minute/IP; the API to 120 requests/minute/token.
When the API is disabled in settings, every call returns `503`.

## Endpoints

All responses are JSON: `{data: …}` on success (lists add
`meta: {total, limit, offset}`), `{error: {message}}` on failure.
Lists accept `?limit&offset&search` plus simple filters
(`project_id`, `status_id`, `client_id`, `assigned_to`, `status`, …).

| Method | Path | Notes |
|---|---|---|
| POST | `/auth/login` | email + password → token |
| POST | `/auth/logout` | revoke current token |
| GET | `/auth/me` | current user |
| GET | `/dashboard/stats` | scoped totals, staff only |
| GET, POST | `/projects` | list / create |
| GET, PUT/PATCH/POST | `/projects/{id}` | get / update |
| GET, POST | `/tasks` | list / create |
| GET, PUT/PATCH/POST | `/tasks/{id}` | get / update |
| POST | `/tasks/{id}/status` | `{status_id}` |
| GET | `/task-statuses` | status list |
| GET, POST | `/clients` | list / create |
| GET, PUT/PATCH/POST | `/clients/{id}` | get / update |
| GET, POST | `/leads` | list / create |
| GET, PUT/PATCH/POST | `/leads/{id}` | get / update |
| GET | `/invoices` | list (read-only) |
| GET | `/invoices/{id}` | get with line items |
| GET, POST | `/tickets` | list / create (`description` becomes first comment) |
| GET | `/tickets/{id}` | get with comments |
| POST | `/tickets/{id}/reply` | `{description, is_note?}` |
| GET | `/team-members` | staff list |
| GET | `/notifications` | own notifications (`is_read` flag) |
| POST | `/notifications/{id}/read` | mark as read |

There are **no DELETE endpoints** by design.

## Permission model

Mirrors RISE role permissions (`Security_Controller::get_access_info` and
its `can_*` helpers):

- **Admin staff**: everything.
- **Non-admin staff**: role permissions decide. Projects are
  project-member-scoped unless `can_manage_all_projects`; tasks follow
  `show_assigned_tasks_only`, otherwise member-project scope; clients /
  leads / invoices / tickets follow their module permission
  (`all` / `own` / `read_only` / `specific` / `assigned_only` /
  own-client / own-created invoices). Writes need the matching RISE
  permission (`can_create_projects`, `can_create_tasks`, `can_edit_tasks`,
  `can_update_only_assigned_tasks_status`, …). Dashboard counts use the
  same scoping; modules without access report `null`.
- **Client users**: only their own `client_id` projects, invoices and
  tickets (create/reply allowed, internal notes hidden), own
  notifications and task statuses. No clients, leads, tasks, team
  members or dashboard.

Simplifications vs the web UI: client users cannot create projects via the
API even if `client_can_create_projects` is on; invoices are read-only;
out-of-scope rows return 404 (not 403) so existence is not leaked.

Every request is audited (method, path, user, status, IP — never passwords
or tokens). CORS is open (`*`) with `OPTIONS` preflight support.

## Tests

```
php plugins/RiseRestApi/tests/run_tests.php
```

Standalone harness (no CodeIgniter/DB): token format/hash, password
verification (bcrypt + legacy md5), pagination, permission matrix and
scoping decisions, entity config, routing table, all 12 language files.
