# software-project
# Student Information System (SIS) — PHP + MySQL

Phase 2 implementation of the SRS (Phase 1). Three role portals (Student, Teacher, Administrator) behind one login page.

## Requirements
- XAMPP (Apache + MySQL/MariaDB + PHP 8.1 or newer)
- PHP extensions `pdo_mysql` and `mbstring` (both enabled by default in XAMPP)

## Install on Windows / XAMPP
1. Copy the `software-project` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin` → **Import** → choose `database/sis.sql` → **Go** (fresh install, includes demo data).
   - Already have an older `sis_db`? Import `database/repair_database.sql` instead: it keeps your data, creates missing tables and adds the new columns (needs MariaDB 10.4+, the XAMPP default).
4. If your MySQL settings differ from the XAMPP defaults, edit `config/database.php` (or set `SIS_DB_HOST/NAME/USER/PASS`).
5. Visit `http://localhost/software-project/`.

> `database/sis.sql` **drops and recreates** every SIS table. Never re-import it over data you want to keep.

## Demo accounts
| Role | Email | Password |
|---|---|---|
| Admin | `admin@sis.edu` | `Admin#2026!` |
| Teacher | `hany@sisteacher.edu` (CS101, CS301, CS350) | `Teacher#2026!` |
| Teacher | `sara@sisteacher.edu` (EE204, ME220) | `Teacher#2026!` |
| Student | `mariam@sisstudent.edu` | `Student#2026!` |
| Student | `omar@sisstudent.edu` | `Student#2026!` |

New self-registered accounts must use `@sisstudent.edu` (Student) or `@sisteacher.edu` (Teacher). Administrator accounts cannot be registered.

## Project layout (MVC)
```
app.php, login.php, register.php, forgot.php, reset.php, logout.php   entry points (front controllers)
app/Controllers/   AuthController (login, register, reset), PortalController (all portal actions + page data)
app/Models/        Repository (base) + User/Person/Course/Enrollment/Academic/Announcement/Notification repositories
app/Services/      Database (singleton), Auth, Validator, Grading (marks/GPA/attendance), EnrollmentPolicy (registration rules)
views/             layout/ (shared frame), auth/ (4 pages), pages/ (one view per page)
includes/          bootstrap.php (session, helpers), menus.php (role => menu)
assets/            css/ (shared design system + portal.css), js/app.js
database/          sis.sql (clean install), repair_database.sql (non-destructive upgrade)
tests/             run.php (unit tests), smoke.sh (end-to-end test against a running server)
docs/              SDD.md, diagrams.md, phase2-checklist.md
```

## Business rules (SRS section 3.5)
| Rule | Implementation |
|---|---|
| BR-1 max 18 credit hours (approved + pending) | `EnrollmentPolicy` |
| BR-2 attendance minimum 75 % | `Grading::atRisk`; Present and Late count as attended |
| BR-3 Midterm /20, Coursework /30, Final /50 | `Validator::mark`, `PortalController::saveMarks` |
| BR-4 grade points A+/A 4.0 … F 0.0 | `Grading::points` |
| Letter grade from the total | 97 A+, 93 A, 90 A-, 87 B+, 83 B, 80 B-, 77 C+, 73 C, 70 C-, 67 D+, 60 D, below 60 F (the SRS gives points but no thresholds; this scale is an assumption) |
| BR-5 enrolled only after admin approval | `enrollments.status` |
| BR-6 password at least 8 characters | `Validator::password` |
| BR-7 role from e-mail domain | `Validator::roleFromEmail` |

## Tests
```bash
php tests/run.php                       # 38 unit tests, no database needed
php -S 127.0.0.1:8080                   # in the project folder, with a freshly imported sis.sql
bash tests/smoke.sh                     # 66 end-to-end checks against the SRS requirements
```
`smoke.sh` changes data (creates a student, courses, grades); re-import `sis.sql` before running it again.

## Password reset
`forgot.php` creates a one-time token (stored as a SHA-256 hash, valid 30 minutes). There is no mail server in the prototype, so the link is shown on screen. In production set `show_reset_link` to `false` in `config/app.php` and e-mail the link.

## Security
Prepared PDO statements everywhere, `password_hash`, session ID regeneration, CSRF token on every POST, role checks on every write action and page, output escaping, deactivated accounts lose access immediately, CSV export neutralises formula cells.

## Known limits
- Not configured for HTTPS (normal for local XAMPP); production needs HTTPS, rate limiting and real e-mail.
- No machine-learning feature.
- Timetable generation, payments and exam seating are out of scope (SRS section 1.3).
