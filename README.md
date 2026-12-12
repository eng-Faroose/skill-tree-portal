<!-- Owner: Fares (branch: auth-layout) -->

# Skill-Tree Learning Portal

Project 14: a small university team project. Lessons are text pages arranged as a tree of nodes, and a node unlocks only when its parent is complete. A student logs in, sees a dashboard with a progress bar, reads a lesson, clicks "Mark as complete", and the next node unlocks. An admin adds and deletes lessons. Plain PHP 8 + MySQL through PDO, Bootstrap 5.3 and Tailwind from CDN, vanilla JS. No Composer, no npm, no build step: copy the folder into `htdocs` and it runs.

## Team

| Name | Branch | Files |
|------|--------|-------|
| Fares | `auth-layout` | `includes/init.php`, `includes/header.php`, `includes/footer.php`, `login.php`, `register.php`, `logout.php`, `assets/css/style.css`, `assets/js/main.js`, `README.md`, `.gitignore` |
| Mohammad Ahmed | `student-pages` | `index.php`, `skilltree.php`, `lesson.php`, `assets/css/skilltree.css` |
| Mohamed Al shaer | `data-layer` | `includes/functions.php`, `database/schema.sql`, `database/seed.sql` |
| Jana Mohamed | `dashboard-admin` | `dashboard.php`, `admin.php`, `assets/css/dashboard.css` |

## Quick start

1. Copy this folder to `C:\xampp\htdocs\skill-tree-portal`.
2. Start Apache and MySQL in the XAMPP control panel.
3. In phpMyAdmin, import `database/schema.sql`, then `database/seed.sql`.
4. Open http://localhost/skill-tree-portal.
5. Log in: `admin@portal.test` / `admin123`, or `student@portal.test` / `student123`.

Database settings are at the top of `includes/init.php` (XAMPP default: user `root`, empty password).

## Workflow

1. Work only on your branch: `auth-layout`, `student-pages`, `data-layer`, `dashboard-admin`. Fares merges into `dev`, then `main`.
2. Commit format: `feat(student-pages): skill tree grid` or `fix(dashboard-admin): progress width`.
3. Push at the end of every work session.
4. Need a change in someone else's file? Tell them; never edit it yourself.

## 12-day plan

- Day 1: everyone clones, imports the DB, logs in with the demo accounts.
- Days 2-4: parallel build — Mohammad: tree + lesson pages; Mohamed: functions + DB; Jana: dashboard + admin; Fares: auth + layout.
- Days 5-7: real data — tree from MySQL, progress bar, text lessons from the DB.
- Days 8-9: mark-complete flow, delete lesson, responsive fixes.
- Day 10: merge into `dev`, full-team test, bug list.
- Day 11: fixes, README screenshots.
- Day 12: merge to `main`, demo rehearsal. Days 13-14 are buffer.
