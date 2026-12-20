# Intern Roadmap

Department-wise intern learning roadmap for RISE CRM (intern.digi5.net).

- Departments: DevOps, Software Engineering, Digital Marketing (admin can add/edit/delete).
- Each department has ordered topics with start/end dates. Status `auto` follows the
  dates: past = Completed, running today = Now Running (pointed/highlighted),
  future = Upcoming. Admin can override a topic's status manually.
- Seeded on install with the 12-week cohort plan, 15 Dec 2026 – 14 Mar 2027.
- Dashboard gadget: staff add the **Intern Roadmap** widget from the dashboard
  editor (Plugins group). It shows department tabs, progress, and the timeline.
- Full page: `/intern_roadmap` (left menu). Admin CRUD is on the same page.
- MCP: RiseMcp exposes `roadmap_list`, `roadmap_topic_create`,
  `roadmap_topic_update`, `roadmap_topic_delete` (confirm=true),
  `roadmap_department_create`, `roadmap_department_update` once this plugin's
  tables exist (i.e. after install). Error logs: existing `error_logs_list` /
  `error_log_read` tools.
- Design: flat solid colours, SVG icons, no emoji, custom toast + confirm popup.
- Uninstall drops the two `intern_roadmap_*` tables.
