# DIGI5 Brainstorming (RISE plugin)

Live Excalidraw whiteboards inside every RISE project, in DIGI5 branding
(blue `#0000FE`, flat solid, real DIGI5 logo, SVG icons, no emoji).

- Activate in Settings → Plugins → Brainstorming. **No plugin key /
  activation key / purchase code is needed.**
- Every project page gets a **Brainstorming** tab. Project members (and
  admins / the project creator) can create one or many boards per project.
- Opening a board joins a live room: everyone sees each other's named,
  coloured mouse cursors and drawings in real time.
- **Board data autosaves to the RISE database**
  (`brainstorming_boards.content`, debounced ~1.5s, plus a final save on
  page close) and is restored exactly on reload.
- Live sync runs on the `brainstorm-collab` service in the RISE
  docker-compose (socket.io, port 3001). Join tokens are HMAC-signed by
  PHP and verified back against `brainstorming/verify_token`, so only
  logged-in project members can enter a room. If the collab server is
  unreachable the board still works solo and still autosaves.

Domain: Dokploy domain attached to service `brainstorm-collab`, port 3001
(default `brainstorm.189-31-43-169.sslip.io`; to use a branded domain add
a DNS A record `brainstorm.digi5.net` → VPS IP, attach it in Dokploy, and
update `collab_url` in `brainstorming_settings`).

Tests: `php plugins/Brainstorming/tests/run_tests.php`
