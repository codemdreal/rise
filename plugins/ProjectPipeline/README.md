# Project Pipeline (RISE plugin)

Project board for developer + DevOps interns at intern.digi5.net.

Stages: Idea -> Features (tick selected, version v1 / v2 / later) -> UI Mockup
-> Database Design -> Frontend -> Backend. Every item has an assignee and a
status (To Do / In Progress / In Review / Done) and project progress.

Permissions (admin only):
- Plugin access: all team members, or restricted to selected roles / people.
- Per project: everyone with plugin access, or restricted to selected
  roles / people. Admins always have access.

Seeds the "AI Tutor — Student + Parents App" project on install.

## v1.1.0 — RISE Project link + tab
Pipeline projects can link to a RISE Project (`linked_project_id`, selector in Admin project form).
Linked pipeline appears as a **Project Pipeline tab inside the RISE project page**
(`app_filter_team_members_project_details_tab` -> `project_pipeline/tab/<id>`), and the board
links back to the RISE project. AI Tutor auto-links to RISE project 4; others auto-link on exact title match.
