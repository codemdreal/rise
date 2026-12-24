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

## v1.2.0 — View / Edit / Supervise levels + conversion
Permission levels per role/person, at plugin level (restricted mode, or a
default level for all team members) and per project (inherit or restricted
with its own levels). A person's level beats their role level. Admin =
Supervise.
- View only: see the board, no add/edit/convert controls (server-enforced).
- Edit: add/edit items and convert; new items start To Do, assigned to the
  creator. Cannot change status/assignee/selection or delete.
- Supervise: everything Edit can, plus status, assignee, selection, delete.
The project-page tab is now fully usable (add/edit/convert inline), not
read-only. Conversion: Idea -> Feature (linked, deduped, origin badge) and
Feature -> real RISE Task in the linked project (deduped via
converted_task_id, task link badge). Convert requires Edit or above.
Existing grants migrate to Edit; existing default (all staff) stays Edit
until an admin changes the default level.

## v1.3.0 — Project-dependent pipelines (tab only)
Pipelines belong to a RISE project, like Brainstorming boards. No sidebar
menu, no standalone creation: open a project -> Project Pipeline tab ->
New Pipeline. One project can have many pipelines (cards -> board, back to
list). Creating needs Edit or above (View cannot create); without a project
creation is rejected server-side. The old standalone page is only a notice,
plus an admin rescue list to attach legacy unlinked pipelines to a project
(auto-link still runs first; AI Tutor stays on RISE project 4).
Permissions live in a dedicated Permissions popup (button on each pipeline
card/board): admin manages plugin + pipeline levels; a Supervisor of a
pipeline manages that pipeline's levels; Edit/View cannot manage
permissions (server-enforced, supervisor cannot lock themselves out).
Item rows: clear status badge outside (To Do / In Progress / In Review /
Complete, colour + icon), assignee avatar + name outside, and Edit /
Convert to Feature / Convert to Task / Delete inside a three-dot menu
(View: no menu; Edit: edit+convert; Supervise: +delete).
Assignees: only members of the RISE project (project_members + creator)
can be assigned — dropdown lists project members only and the server
rejects anyone outside the project. New items auto-assign to the creator
only when they are a project member.

## v1.3.1 — accidental-delete recovery

Delete was already soft (deleted=1); v1.3.1 restores the accidentally
deleted AI Tutor pipeline once on first load after deploy (pipeline + all
items exactly as they were), adds an admin Deleted pipelines restore list
(project tab + standalone page), keeps permission grants on delete, and
requires typing the pipeline name exactly to delete a pipeline.
