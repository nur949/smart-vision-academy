# Backup and restore

## What is backed up

| Type | Contents | When |
|---|---|---|
| Database | Full SQL dump of every table (`database.sql` inside the zip) | Daily 02:30 Dhaka time, and on demand |
| Files | `public/uploads` (images, covers, notices) and `storage/app/private` (PDFs, payment proofs, written answers) | On demand |
| Full | Database and files | Weekly, Friday 03:00 Dhaka time, and on demand |

Backups are zip files in `storage/app/backups` (outside the web root, blocked by `.htaccess`). The dump is written in PHP, so it works even where `mysqldump` and `exec()` are disabled.

## Retention

- Automatic backups: the newest **7** are kept (Admin > Site settings > Backups > "Automatic backups to keep").
- Manual and pre-restore backups are kept until deleted.
- Download a full backup **every week** and keep it off the server (Google Drive owned by the Academy, or an external disk). Server backups do not protect against losing the hosting account.

## Restore from the admin panel

1. Admin > Backups. Only the Super Admin can open this screen.
2. Click **Restore** on the backup you want.
3. Tick "Also restore uploaded files" if needed (files and full backups only).
4. Type `RESTORE`, enter your password, confirm.
5. The system first saves a safety copy of the current database (`pre-restore`), then restores. All restores are recorded in Activity logs.

Everything entered after the backup time is lost, apart from the safety copy.

## Restore manually (server unavailable or panel broken)

1. Unzip the backup on your computer.
2. In cPanel > phpMyAdmin, select the database, Import `database.sql` (utf8mb4).
3. Upload `uploads/` into `public_html/uploads/` and `private/` into `~/smartvision/storage/app/private/`.
4. Run `php artisan cache:clear && php artisan config:cache`.

## Restore test record

A verified backup-and-restore test is required before launch. Fill in for each test:

| Date | Backup file | Restored on | Checked by | Result |
|---|---|---|---|---|
| 09 Oct 2026, 12:55 PM (Dhaka) | sva-full-2026-10-09_125558.zip (3.6 MB, database and files) | staging, smart.marketleadbd.com | Fara IT | Pass. A record created after the backup was removed by the restore; users, books, courses and covers intact; safety copy saved; backup list re-indexed (7 of 7 files). |

Check after the restore: log in as Super Admin, open a student, an enrollment with a payment proof, an order invoice, a QR code redirect and a protected lesson PDF.

## Responsible contacts

- Technical: admin@smartvisionacademy.com (forwards to the Chairman)
- Ownership and recovery: smartvisionacademy2020@gmail.com
- Developer support: Fara IT Fusion Ltd., https://faraitltd.com
