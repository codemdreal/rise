# Rise Webhooks

Incoming + outgoing webhooks for Rise CRM. Admin UI: **Settings → Webhooks**
(`/webhooks_settings`). Install + activate in **Settings → Plugins**
(purchase-code field can be left empty).

## Incoming webhooks

1. Settings → Webhooks → *Incoming webhooks* → name it, pick an action
   (create lead / client / task / ticket, or log only), optionally set a
   field mapping, **Create endpoint**.
2. Copy the URL shown once: `https://intern.digi5.net/webhook/in/whin_...`
   (only the token hash is stored — treat the URL as a secret).
3. POST JSON to it from Zapier / Make / n8n / a form / anything:

```bash
curl -X POST https://intern.digi5.net/webhook/in/YOUR_TOKEN \
  -H "Content-Type: application/json" \
  -d '{"name":"Acme Ltd","phone":"+8801...","website":"acme.example"}'
```

Response: `201 {"success":true,"action":"lead","id":123}`.
Invalid token → `401`, disabled endpoint → `403`, missing required field → `422`.

**Field mapping** (optional JSON, CRM field : payload dot-path):

```json
{"company_name":"name","phone":"contact.phone","city":"address.city"}
```

With no mapping, same-name fields are used plus aliases
(`name` → company_name/title, `message`/`note` → description).
Every payload is logged (Settings → Webhooks → *Recent incoming payloads*).

Allowed fields per action — lead/client: company_name, address, city, state,
zip, country, website, phone, currency (+ lead_status_id, lead_source_id,
owner_id for leads); task: title, description, project_id, assigned_to,
deadline, start_date, status_id, priority_id, points, labels, milestone_id;
ticket: title, client_id, project_id, ticket_type_id, assigned_to, status, labels.

## Outgoing webhooks

1. Settings → Webhooks → *Outgoing webhooks* → name, target URL, tick events,
   **Create subscription**. Copy the signing secret (`whsec_...`).
2. Events: `project|task|client|lead|invoice|ticket` ×
   `created|updated|deleted|status_changed`, plus `payment.received`.
3. Use **Test ping** to verify your receiver.

Delivery: `POST` JSON

```json
{"event":"lead.created","id":123,"data":{...},"occurred_at":"2026-12-16T01:00:00+00:00","source":"rise-crm"}
```

Headers: `X-Rise-Event`, `X-Rise-Delivery`,
`X-Rise-Signature: sha256=HMAC_SHA256(secret, raw body)`.
Verify the signature against the raw request body before trusting a payload.

Failures (non-2xx or timeout) retry after 1m, 5m, 30m, 2h, 12h
(6 attempts total), driven by the RISE cron. Every attempt is in the
*Recent deliveries* log. Disable or delete a subscription any time.

Events fire from RISE's data hooks, so changes made in the UI, via the
REST API plugin, via MCP, or by an incoming webhook all trigger outgoing
webhooks the same way.

## v2.0 Visual dashboard

- Stats cards + 14-day received/sent/failed chart + activity timeline
- Per-endpoint **Visualize & map**: JSON tree, click field to map, recent payloads, sample payload, **Capture test data** (waiting mode, auto-shows fields)
- Mapping transforms: default value, concat multiple paths with separator; optional JSON view
- Conditions (equals/contains/exists/gt/lt…) for incoming + outgoing; duplicate detection by payload path
- Outgoing payload preview, custom headers; delivery/incoming search+filter, headers & response viewer, replay/resend, CSV export

## Multi-action pipeline (v2.1.0)
One incoming endpoint can run many actions in order (e.g. create client →
project → task → ticket from the same payload). Each step has its own
mapping, conditions, transforms, enable toggle and optional `loop_path`
(array in payload = one record per item, max 100). Link steps by mapping
`{"client_id":{"from_step":"client"}}`, or leave client_id/project_id
unmapped and they auto-fill from earlier client/lead/project steps.
Existing single-action endpoints keep working unchanged (treated as a
one-step pipeline). Response: `{success, results:[{key,type,status,id}],
created:{key:[ids]}}` plus legacy `action`/`id` for single-step.


## v3.0.0 — Visual flow builder + authorization

- **n8n-style canvas for incoming AND outgoing**: dotted canvas, drag nodes, curved wires (drag port → port), zoom/pan, node palette, click node → config drawer with drag-drop expression mapping + live preview, Test flow with per-node result badges, Execute flow (incoming).
- Incoming nodes: Webhook trigger → Create lead/client/project/task/ticket, IF/Condition (true/false branches), Transform, HTTP Request (auth: none/Bearer/Basic/API key/HMAC), Log.
- Outgoing nodes: CRM Event trigger → Condition → Transform (reshape payload) → HTTP Request node(s) with auth; each HTTP node is a logged, retried delivery. Legacy subscriptions without a flow keep working.
- **Incoming authorization** (in the trigger node): secret URL only, Bearer token, Basic auth, API key (custom header), HMAC signature (custom header, sha256/sha512/sha1), plus IP allowlist (exact/CIDR). Credentials hashed at rest (HMAC secret stored for verification), rotate + test auth in UI.
- Existing pipelines convert automatically to a chained flow; data stays compatible.

## v3.1.0 — Node drag fix + Facebook/Meta webhooks

- Flow builder: dragging a node now moves it (click vs drag threshold; the config drawer opens on click only, not on drag start).
- **Facebook/Meta incoming auth** (trigger node → Authorization → "Facebook / Meta webhook"): per-endpoint verify token (hashed at rest, auto-generated or your own, rotate shows a new one once) + Meta app secret. GET verification handshake (`hub.mode`/`hub.verify_token`/`hub.challenge`) echoes the challenge; POSTs are verified via `X-Hub-Signature-256` (sha1 `X-Hub-Signature` fallback) and acked with HTTP 200. `entry[]` payloads run the flow once per entry, merged over the top level (`object`, `_meta.entry_id`), so mapping paths like `messaging.0.message.text` or `changes.0.value.leadgen_id` work.
