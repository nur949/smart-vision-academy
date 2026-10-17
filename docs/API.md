# API v1 (Android and iOS apps)

Base URL: `https://smartvisionacademy.com/api/v1`. Send `Accept: application/json`. Protected endpoints need `Authorization: Bearer {token}`. Rate limit: 90 requests per minute per user or IP.

Errors: `422` validation (`{"message", "errors": {field: [..]}}`), `401` not logged in, `403` no access (`code`: `no_access`, `login_required`), `404`, `409` exam time over, `429` too many requests.

## Public

| Method | Path | Notes |
|---|---|---|
| GET | `/config` | Name, logo, contacts, delivery charges, payment methods, districts |
| GET | `/home` | Banners, categories, featured courses, free exams, books, notices |
| GET | `/categories?type=course\|book` | Category tree and programmes with years |
| GET | `/courses?category=&programme_id=&q=` | Paginated (`data`, `meta`) |
| GET | `/courses/{slug}` | Full course with batches and module outline. `my_enrollment` when a token is sent |
| GET | `/books?category=&type=&q=` | Paginated |
| GET | `/books/{slug}` | Full book with QR resources |
| GET | `/notices?category=`, `/notices/{slug}` | |
| GET | `/resources?type=`, `/resources/{slug}`, `/resources/{slug}/file` | Restricted resources need a token and access |
| GET | `/exams`, `/exams/{slug}` | `can_start` and `reason` |
| POST | `/exams/{slug}/start` | Guests send `guest_name`, `guest_phone`. Returns attempt with `token`, `seconds_left`, `questions[]` (options carry `value`) |
| GET | `/attempts/{token}` | State and result |
| POST | `/attempts/{token}/answer` | `question_id`, `option` (the option `value`) or `text`. Autosave |
| POST | `/attempts/{token}/submit` | Scores and returns the result |
| POST | `/cart/quote` | `items[{book_id, quantity}]`, `delivery_zone`, `coupon_code` |
| POST | `/orders` | `items[]`, `name`, `phone`, `email`, `address`, `district`, `delivery_zone`, `payment_method` (`cod` or a method code), `sender_number`, `transaction_id`, `payment_proof` (file), `coupon_code`, `note` |
| GET | `/orders/track?order=&phone=` | |
| POST | `/auth/register` | `name`, `phone`, `email`, `password`, `device_name`. Returns `token` |
| POST | `/auth/login` | `login` (mobile or email), `password`, `device_name`. Students only |

## Student (token required)

| Method | Path | Notes |
|---|---|---|
| POST | `/auth/logout` | Revokes the current token |
| GET / POST | `/me` | Profile, update (multipart for `avatar`) |
| GET | `/me/notifications`, POST `/me/notifications/read` | |
| GET | `/me/enrollments` | Status, access dates, progress |
| POST | `/courses/{slug}/enroll` | Same fields as the website admission form, `agree=true`, optional `payment_proof` |
| GET | `/me/enrollments/{id}/learning` | Modules, lessons with completion, exams, notices. 403 until approved |
| GET | `/lessons/{id}` | Content, embed URL, `file_url`, `watermark` text |
| GET | `/lessons/{id}/file` | Streams the protected file |
| POST | `/lessons/{id}/complete` | `undo=true` to unmark |
| GET | `/me/attempts`, `/me/orders` | |

The website and the API share the same services (`Admissions`, `Orders`, `ExamRunner`), so rules such as "access opens only after verification" are identical in the app.
