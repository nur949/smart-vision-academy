# Smart Vision Academy, version 2 plan

This plan follows the new requirements brief (10 Minute School style, Bangla first, quiz engine, MCQ practice builder, shop). It upgrades the existing platform instead of rebuilding it.

## Decisions and assumptions

| Topic | Decision |
|---|---|
| Stack | Keep Laravel 13, MySQL, Blade, Alpine.js (CSP build) and AJAX. The brief allows a different stack. The site runs on shared cPanel, which cannot host Next.js, and about 70% of the brief already exists and is tested. |
| Platform name | Smart Vision Academy |
| Language | Bangla is the default UI, with an English toggle (বাং / EN) saved per visitor. Numbers, prices and dates use Bangla digits in Bangla mode (৳৬৯৯, ১২ মিনিট, ১৬ সেপ্টেম্বর, ২০২৬). This replaces the earlier English-only setting. |
| Fonts | Hind Siliguri for Bangla and Inter for English, as the brief says. |
| Colours | Brand red `#E5383B`, CTA green `#1CAB55`, exam and secondary actions in purple `#5B3DF5`, dark hero sections `#0B0F19`, white and light grey `#F5F6F8` pages. The logo is recoloured to match. |
| Tagline | "নার্সিং ভর্তি ও চাকরি প্রস্তুতি, এবার সবকিছু এক প্ল্যাটফর্মে". The team rule bans em dashes, so the brief's dash becomes a comma. |
| OTP | One "ইমেইল বা ফোন নম্বর" field. A phone number gets a 6-digit OTP, and an email gets a password. Sending SMS needs a gateway account (SSL Wireless, BulkSMSBD, Alpha SMS and so on). Until one is set, the code is written to the log in local mode. |
| Payments | Manual bKash, Nagad, Rocket and bank payments with transaction ID, plus cash on delivery, as today. The bKash and SSLCommerz gateways are built behind a driver and switched on when merchant credentials are available. |
| Video | YouTube unlisted and Vimeo embeds now. A Bunny Stream signed-URL driver is added when an account is created. |
| Push and SMS notifications | In-site notifications and email now. The SMS driver uses the same gateway as OTP. |

Questions for the Academy, which do not block Phase 1:

1. Which SMS gateway, and which sender ID?
2. Is there a bKash merchant account, or an SSLCommerz store ID?
3. Is there a WhatsApp group link for each course?

## (a) Folder structure (new items marked +)

```
app/
  Http/Controllers/
    Site/        Home, Course, Shop, Exam, Nav, Page, Auth (+ OTP flow), + Practice, + Leaderboard, + Locale
    Student/     Dashboard (+ analytics), Learning (+ video progress, materials)
    Admin/       existing CRUD + Exam (+ tab-switch rules), + Practice settings
    Api/V1/      app API (unchanged, extended per phase)
  Http/Middleware/ + SetLocale
  Models/        existing + OtpCode, LessonMaterial, TabSwitchLog, PracticeSession, Address, Payment, CourseReview
  Services/      Admissions, Orders, Cart, ExamRunner (+ tab-switch, per-question penalty), + PracticeBuilder, + Analytics, + Otp, + Sms (driver), + PaymentGateway (driver)
  Support/       helpers (+ bn(), num(), taka(), bn_date()), Icon, Uploader, ...
lang/
  + bn.json      Bangla UI strings (default)
  + en.json      English overrides
resources/views/
  layouts/       site (+ new navbar and footer), student, admin
  site/          home (rebuilt), courses, shop, exams (+ quiz, review, leaderboard), + practice, auth (+ unified)
  components/    + course-card, + book-card, + skeleton, + locale-switch
public/assets/site/
  + theme.css    design system tokens and components (10MS style)
  app.js         Alpine components (+ quiz timer, tab watch, practice builder)
```

## (b) Database schema (brief model to Laravel tables)

| Brief model | Table | Status |
|---|---|---|
| User, Role | users (role column, roles in config/roles.php) | exists, + `locale`, + `notices_seen_at` |
| OtpCode | + otp_codes (identifier, code_hash, expires_at, attempts) | new, Phase 2 |
| Category | categories (type course or book, parent) | exists, + `name_en`. The 8 brief categories are added in Phase 1 |
| Course | courses | exists, + `whatsapp_group_url`, + `bundled_book_id`, + `name_en` fields where needed |
| Subject | subjects | exists |
| Lecture | lessons (inside modules, which map to a subject) | exists, + `modules.subject_id` |
| Material | + lesson_materials (lesson_id, title, file, type) | new, Phase 3 |
| Video | lessons.video_url | exists |
| LiveClass | lessons type live (live_at, live_url) | exists |
| Enrollment | enrollments | exists |
| LectureProgress | lesson_progress | exists, + `position_seconds` |
| Question, Option | questions (options as JSON, correct_option, explanation, marks) | exists, + `penalty` per question |
| Quiz, QuizQuestion | exams, exam_question | exists, + `tab_switch_limit`, + `lesson_id` |
| QuizAttempt, AttemptAnswer | exam_attempts, attempt_answers | exists, + `tab_switches`, + `mode` (exam or practice) |
| TabSwitchLog | + tab_switch_logs (attempt_id, left_at, back_at) | new, Phase 4 |
| PracticeSession | + practice_sessions (user, settings JSON, question_ids, mode) | new, Phase 5 |
| Leaderboard | computed from exam_attempts (final marks, then fewer wrong, then less time) | exists |
| Product, ProductCategory | books (+ `product_type`: book, question_bank, model_test, omr, reference; + `specialty`), categories type book | exists, extended Phase 6 |
| Cart, CartItem | session cart, plus + carts for logged-in users | Phase 6 |
| Order, OrderItem | orders, order_items | exists |
| Address | + addresses | new, Phase 6 |
| Payment | + payments (gateway, amount, status, payload) | new, Phase 6 |
| Coupon | coupons | exists |
| Notice | notices | exists |
| Banner | sliders | exists |
| Testimonial | testimonials | exists |
| Notification | notifications | exists |
| Review | + course_reviews (course, user, rating, body, approved) | new, Phase 3 |

## (c) Routes

Existing routes stay working. The brief's URLs are added as aliases.

Public:
- `/` home
- `/all-course?category=` all courses (alias of `/coaching`)
- `/course/{slug}` course detail (alias of `/courses/{slug}`)
- `/shop`, `/shop?category=`, `/book/{slug}` shop (aliases of `/publications`, `/books/{slug}`)
- `/cart`, `/checkout`, `/track-order`
- `/notices`, `/notices/{slug}`
- `/contact`, `/about`, `/faq`, `/privacy-policy`, `/refund-policy`, `/terms`
- `/tests`, `/tests/{slug}`, `/tests/{slug}/leaderboard`
- `/locale/{bn|en}` language switch

Auth (Phase 2):
- `GET /auth` unified sign-in
- `POST /auth/identify` decides OTP or password
- `POST /auth/otp/verify`, `POST /auth/password`, `POST /auth/name`, `POST /logout`

Learning (Phase 3 to 5):
- `/my` dashboard (today's live class, progress, analytics)
- `/my/courses/{enrollment}` course content (subject accordions, lecture cards)
- `/my/lessons/{lesson}` lecture page (materials, video with resume and speed, quiz button)
- `/attempt/{token}` quiz, `/attempt/{token}/review` answer review
- `/practice` MCQ practice builder, `POST /practice/start`, `/practice/{session}` practice runner

Admin: the existing `/admin/...` routes, extended each phase.

## Phases

1. Language system, design system, navbar and footer, home page (all 11 sections).
2. Unified OTP or password auth, all-courses page with chips, course detail in 10MS layout, enrollment and payment.
3. Course content, lecture page, video and PDF, dashboard with today's live class.
4. Quiz engine (timer, per-question penalty, tab-switch auto-submit), result popup, answer review, leaderboard podium.
5. Free MCQ practice builder and progress analytics.
6. Shop upgrade, cart, checkout, order tracking, bundled books.
7. Admin and teacher panel additions, notices, notifications.
8. SEO, performance, tests, deployment.

Each phase ends with a summary, and the next phase starts after confirmation.
