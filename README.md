<!-- Owner: Fares (branch: auth-layout) -->

# Skill-Tree Learning Portal

Project 14: a small university team project. Semesters contain courses; courses contain text lessons (skills). A skill unlocks when its prerequisites are completed. A student logs in, sees a dashboard with a progress bar and the next available skill, reads the lesson text and marks it complete. An admin adds courses and lessons, and deletes lessons. Plain PHP 8 + MySQL through PDO, Bootstrap 5.3 and Tailwind from CDN, vanilla JS. No Composer, no npm, no build step: the folder runs as it is.

## Team

| Name | Branch | Files |
|------|--------|-------|
| Fares | `auth-layout` | `includes/init.php`, `includes/header.php`, `includes/footer.php`, `login.php`, `register.php`, `logout.php`, `assets/css/style.css`, `assets/js/main.js`, `README.md`, `.gitignore` |
| Mohammad Ahmed | `student-pages` | `index.php`, `skilltree.php`, `lesson.php`, `includes/tree.php`, `assets/js/skilltree.js`, `assets/css/skilltree.css` |
| Mohamed Al shaer | `data-layer` | `includes/functions.php`, `database/schema.sql`, `database/seed.sql`, `database/demo-users.php` |
| Jana Mohamed | `dashboard-admin` | `dashboard.php`, `admin.php`, `assets/css/dashboard.css` |

## Quick start

1. Start MySQL in the XAMPP control panel. Apache is optional.
2. In phpMyAdmin, import `database/schema.sql` (drops and recreates the tables), then `database/seed.sql`.
3. Create the demo accounts. From the project folder:
   `C:\xampp\php\php.exe database\demo-users.php`
   Expect two lines starting `Demo accounts ready:` and `Student progress:`. This step is required because SQL cannot produce bcrypt password hashes, so `seed.sql` does not insert users. It also seeds test progress for the student account.
4. Start the site. From the project folder:
   `C:\xampp\php\php.exe -S localhost:8000`
5. Open http://localhost:8000 → landing page (`index.php`).
6. Log in: `admin@portal.test` / `admin123`, or `student@portal.test` / `student123`.

Prefer Apache? Copy this folder to `C:\xampp\htdocs\skill-tree-portal`, start Apache, and use http://localhost/skill-tree-portal/ instead of step 4.

Database settings are at the top of `includes/init.php` (XAMPP default: user `root`, empty password).

## Workflow

1. Work only on your branch: `auth-layout`, `student-pages`, `data-layer`, `dashboard-admin`. Fares merges into `dev`, then `main`.
2. Commit format: `feat(student-pages): lesson page` or `fix(dashboard-admin): progress width`.
3. Push at the end of every work session.
4. Need a change in someone else's file? Tell them; never edit it yourself.

## 12-day plan

- Day 1: everyone clones, imports the DB, runs `database/demo-users.php`, logs in with the demo accounts.
- Days 2-4: parallel build — Mohammad: index + lesson pages; Mohamed: functions + DB; Jana: dashboard + admin; Fares: auth + layout.
- Days 5-7: real data — courses and lessons from MySQL, live progress, text lessons.
- Days 8-9: mark-complete flow, delete lesson, responsive fixes.
- Day 10: merge into `dev`, full-team test, bug list.
- Day 11: fixes, README screenshots.
- Day 12: merge to `main`, demo rehearsal. Days 13-14 are buffer.
