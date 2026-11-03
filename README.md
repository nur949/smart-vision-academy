# Smart Vision Academy: Phase 1 Digital Platform

One Laravel platform for the Academy's institutional website, coaching and LMS, online examinations, publications shop, dynamic QR resources and unified administration. Built by Fara IT Fusion Ltd. from the "Phase 1 Final Website Scope" (24 September 2026).

## Screenshots

Light mode, desktop at 1440 px, captured 4 November 2026. Public pages come from the live site; the dashboards use the local demo accounts.

### Website

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/01-home.webp" alt="Home" width="100%"><br><b>Home</b><br><sub>Hero, live class notice and quick routes into every part of the Academy</sub></td><td width="50%" valign="top"><img src="docs/screenshots/02-courses.webp" alt="All courses" width="100%"><br><b>All courses</b><br><sub>Category chips, filters and course cards with admission status</sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/03-course-detail.webp" alt="Course detail" width="100%"><br><b>Course detail</b><br><sub>Syllabus by subject, instructors, fees and enrollment</sub></td><td width="50%" valign="top"><img src="docs/screenshots/13-teachers.webp" alt="Our teachers" width="100%"><br><b>Our teachers</b><br><sub>Searchable faculty list, filtered by subject</sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/14-teacher-profile.webp" alt="Teacher profile" width="100%"><br><b>Teacher profile</b><br><sub>Background, experience, courses taught and student reviews</sub></td><td width="50%" valign="top"><img src="docs/screenshots/15-career.webp" alt="Career and research" width="100%"><br><b>Career and research</b><br><sub>Guides, scholarships and counselling requests</sub></td></tr>
</table>

### Question Bank and practice

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/04-question-bank.webp" alt="Question bank" width="100%"><br><b>Question bank</b><br><sub>Every past paper as an exam card, with type, institution, post and year filters</sub></td><td width="50%" valign="top"><img src="docs/screenshots/05-pdf-papers.webp" alt="PDF papers" width="100%"><br><b>PDF papers</b><br><sub>Catalogue by category and subject with Solve, Preview and Download</sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/06-paper-detail.webp" alt="Paper detail" width="100%"><br><b>Paper detail</b><br><sub>Original numbering, subject tabs, tap-to-check answers and the source PDF</sub></td><td width="50%" valign="top"><img src="docs/screenshots/08-exam-intro.webp" alt="Exam introduction" width="100%"><br><b>Exam introduction</b><br><sub>Original exam rules, topics and the merit list before the timer starts</sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/07-practice.webp" alt="Fast practice" width="100%"><br><b>Fast practice</b><br><sub>Subject and topic tiles with answered counts, no timer</sub></td><td width="50%" valign="top"><img src="docs/screenshots/09-pro-plans.webp" alt="Smart Vision Pro" width="100%"><br><b>Smart Vision Pro</b><br><sub>One plan for paid tests and the full Question Bank: 1, 3, 6 or 12 months</sub></td></tr>
</table>

### Publications and jobs

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/10-shop.webp" alt="Publications" width="100%"><br><b>Publications</b><br><sub>Books, notes and sheets with cart and checkout</sub></td><td width="50%" valign="top"><img src="docs/screenshots/11-book-detail.webp" alt="Book detail" width="100%"><br><b>Book detail</b><br><sub>Preview, contents, delivery and payment options</sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/12-jobs.webp" alt="Jobs: CV and application resources" width="100%"><br><b>Jobs: CV and application resources</b><br><sub>Templates and guides alongside the job board and application tracker</sub></td><td width="50%"></td></tr>
</table>

### Dashboards

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/16-student-dashboard.webp" alt="Student dashboard" width="100%"><br><b>Student dashboard</b><br><sub>Shortcuts, streak, study time, accuracy and daily activity</sub></td><td width="50%" valign="top"><img src="docs/screenshots/17-admin-dashboard.webp" alt="Admin panel" width="100%"><br><b>Admin panel</b><br><sub>Operations at a glance: payments to verify, enrollments, tests and courses</sub></td></tr>
</table>

## Stack

- Laravel 13, PHP 8.3, MySQL / MariaDB (utf8mb4, full Bangla support)
- Admin panel: Tabler 1.0 (CDN), no build step
- Website: hand-written CSS and JS in `public/assets/site`, GSAP from jsDelivr, fonts Plus Jakarta Sans and Hind Siliguri
- Mobile API: Laravel Sanctum bearer tokens, `/api/v1` (see `docs/API.md`)
- Packages: `bacon/bacon-qr-code`, `openspout/openspout`, `laravel/sanctum`, `symfony/html-sanitizer`. See `docs/PACKAGES.md`.

## Run locally

```bash
cp .env.example .env            # set DB_* and SEED_ADMIN_PASSWORD
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve --port=8030
```

- Website: http://127.0.0.1:8030
- Admin: http://127.0.0.1:8030/admin (Super Admin `admin@smartvisionacademy.com`, password from `SEED_ADMIN_PASSWORD`)
- Seeded staff (same password): `coaching.admin@`, `instructor@`, `publications.admin@`, `content@smartvisionacademy.com`
- Demo student: mobile `01800000000`, password from `SEED_STUDENT_PASSWORD` (one approved course, one pending)
- Tests: `php artisan test` (MySQL database `smart_vision_test`, see `phpunit.xml`)

Change every seeded password before UAT. Seeded content is realistic sample data for staging; replace it with the Academy's approved content.

## What is where

| Area | Code |
|---|---|
| Roles and permission matrix | `config/roles.php`, editable under Admin > Staff and roles |
| Generic admin CRUD (30 content types) | `config/admin.php` + `Admin\ResourceController` |
| Site settings, all page copy | `config/settings.php` + Admin > Site settings |
| Enrollment and manual payment | `Services\Admissions`, `Services\EnrollmentService`, `Admin\EnrollmentController` |
| LMS (course > batch > subject > module > lesson) | `Student\LearningController`, `Models\Lesson::visibleFor` |
| Exam engine, scoring, merit | `Services\ExamRunner`, `Models\ExamAttempt::score`, `Models\Exam::recalculateMerit` |
| Question import (Excel/CSV) | `Admin\QuestionImportController` |
| Shop, cart, checkout, stock | `Services\Cart`, `Services\Orders`, `Models\Order::deductStock` |
| Dynamic QR | `Models\QrCode`, permanent URL `/q/{CODE}`, `Admin\QrController` |
| Email routing by department | `Support\Notifier`, Admin > Site settings > Email routing |
| Audit trail | `Models\ActivityLog::record`, Admin > Activity logs |
| Backups | `Support\BackupManager`, schedule in `routes/console.php` |
| API for apps | `routes/api.php`, `Api\V1Controller`, `Api\Present` |

## Business rules built in

- Payment submission never opens course access. Access starts only when staff approve, and closes automatically at expiry.
- Paid PDFs, lesson files, payment proofs and written answers live in `storage/app/private` and are streamed only after an access check.
- Merit ranking: final marks, then fewer wrong answers, then shorter time; staff can review positions before publishing.
- A general printed QR never bypasses course-restricted access.
- Stock moves out when an order is confirmed and returns on cancel or return, with a ledger entry each time.
- Staff two-step verification (TOTP apps) under Admin > My profile.

## Team rules followed

No emojis or em dashes in UI copy, no pill eyebrow badges, Dhaka timezone with date and time display, logo as favicon on every panel, footer credit to Fara IT, GSAP scroll reveals move `y` only with `once: true` and `start: 'top bottom'`. Inline scripts need `nonce="{{ $cspNonce ?? '' }}"` (strict CSP).

## Documents

- `docs/DEPLOYMENT.md`, `docs/BACKUP_AND_RESTORE.md`, `docs/ADMIN_MANUAL.md`, `docs/API.md`, `docs/PACKAGES.md`
