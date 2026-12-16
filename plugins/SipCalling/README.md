# SIP Calling plugin for RISE CRM

Custom SIP trunk calling inside the CRM.

## Features
- Admin connects a SIP trunk: name, host, port, username, password (AES-256-GCM encrypted at rest, key in `writable/sip_calling.key`), caller ID, transport UDP/TCP/TLS, codecs, DTMF mode, channels, registration, SIP domain/realm, WebSocket (WSS) URL, STUN.
- The Callix trunk is prefilled (host 123.0.31.250, port 5060, UDP, username/caller ID 09644661205, codecs G.711a,G.711u,G.729, DTMF RFC2833, 3 channels, registration on) — the admin only enters the SIP password and saves. Saved values always override the defaults.
- Test connection: server-side DNS + TCP/TLS connect or UDP SIP OPTIONS, plus a browser registration test.
- Permissions: role permission "Can use calling (SIP softphone)" (Settings > Roles > Permissions) and per-user override (inherit / allow / deny; deny wins; admins always allowed) in Settings > Plugins > SIP Calling.
- Browser softphone (JsSIP/WebRTC) on every CRM page for permitted users: floating button, full dial pad (long-press 0 for +), DTMF during a call, mute, hang up, call timer.
- Incoming calls: popup with caller name/number, answer / reject, ringtone, browser notification.
- Click-to-call: "Calling" tab on client and lead details with their phone number and call history.
- Call log: direction, number, contact, agent, status (answered/no answer/busy/rejected/failed/cancelled/missed), duration, and a note prompted after each answered call (recording note). Admins see the whole team's history on the Calling page.

## Important: browser calling needs WSS
A browser cannot speak plain UDP/TCP/TLS SIP. The softphone registers over
SIP-over-WebSocket (`wss://...`). Most trunk providers (including Bangladeshi
IP-telephony providers such as Callix) sell UDP trunks; for browser calling you
need one of:
1. A WebRTC/WSS endpoint from the provider (ask them; some offer it), or
2. Asterisk/FreePBX (or similar) in front: it connects to the provider trunk
   over UDP and exposes WSS to the CRM softphone.

Fill the trunk host/port/transport for the provider leg and the WebSocket URL
for the browser leg. The settings page test buttons verify both.

## Activation
Settings > Plugins > SIP Calling > Activate, then open the plugin settings,
enter the trunk, save, test, and set who can call.

## Tests
`php plugins/SipCalling/tests/run_tests.php` — encryption, permission matrix, number cleaning.
