# Smart Vision Academy: Phase 1 Digital Platform

One Laravel platform for the Academy's institutional website, coaching and LMS, online examinations, publications shop, dynamic QR resources and unified administration. Built by Fara IT Fusion Ltd. from the "Phase 1 Final Website Scope" (24 September 2026).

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
- Demo student: mobile `01800000000`, password `Student@2026` (one approved course, one pending)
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
