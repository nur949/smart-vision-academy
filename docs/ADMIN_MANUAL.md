# Admin manual

Admin panel: `https://smartvisionacademy.com/admin`. Sign in with your staff email or mobile. Turn on two-step verification under your name > My profile and security.

## Roles

| Role | Can manage |
|---|---|
| Super Admin | Everything, including staff, role permissions, settings, backups and activity logs |
| Coaching Admin | Students, payments, enrollments, courses, batches, LMS, discussions, notices, reports |
| Instructor / Exam Manager | Own courses' LMS content, discussions, question bank, exams, marking and results |
| Publications / Order Admin | Books, stock, orders, invoices, coupons, payment checks, reports |
| Content Manager | Pages, notices, resources and QR, career, training, research, inquiries |

The Super Admin can change what each role sees under Governance > Staff and roles > Role permissions.

## Daily: verify course payments

1. Operations > Payment verification (the orange number shows how many are waiting).
2. Open an application. Compare amount, sender number and transaction ID with the bKash/Nagad/Rocket statement or bank record. A warning appears if the same transaction ID was used before.
3. Correct: choose the batch, check the access dates, click **Approve enrollment**. The student gets a notification and email, and classes open.
4. Not found: write what is wrong and click **Request correction** (student can fix it) or **Reject**.
5. Every action is saved in the verification history.

Walk-in or cash admission: Coaching > Enrollments > Manual enrollment.

## Courses, batches and LMS

- Academic setup first: Programmes, Years and semesters, Subjects, Categories.
- Coaching > Courses: title, category, programme/year/subject, fee, discount, seats, deadline, access days, benefits, FAQs, syllabus.
- Coaching > Batches: schedule, start and end dates, instructor. Close admission per batch with "Admission open".
- LMS > Modules: belong to a course, optionally one batch only.
- LMS > Lessons: recorded video (YouTube unlisted, Vimeo or Drive link), live class (link and time), PDF or lecture sheet (stored privately), notes, assignment, or a linked exam. Use "Publish from" and "Hide after" to schedule.
- Watermark and copy protection: Site settings > LMS and exams. No browser video is fully protected from screen recording.

## Exams

1. Examination > Question bank: add questions one by one, or **Import from Excel/CSV** (download the template first).
2. Examination > Exams > New exam: type, access (public free test, logged-in, or course students), duration, negative mark, pass mark, schedule, attempts, shuffle, when to show results and explanations.
3. Questions tab: tick questions from the bank, or add N random questions from a subject. Set marks and order.
4. Written answers: Examination > Marking and results. Give marks and feedback per question.
5. Results tab: review the merit list, adjust positions if needed, **Publish results and merit**. Export to Excel.

## Book orders

1. Publications > Orders. New orders are "Pending".
2. For bKash/Nagad orders, verify the payment (Payment verification > Book orders, or inside the order).
3. Set status **Confirmed** (stock is deducted), then **Shipped** with courier and tracking number, then **Delivered**. Tick "Tell the customer" to send an update.
4. Cancelled or returned orders put stock back automatically.
5. Print the invoice from the order page.
6. Stock: Publications > Stock > Adjust stock for new print runs, damage or corrections. Low-stock books appear on the dashboard.

## Resources and QR codes

1. Resources > Resources: upload a PDF or add a video link. Choose who can open it (public, login, course or batch).
2. Resources > QR codes > New QR code: pick the destination (resource, exam, book, course, page or any link) and the book it is printed in.
3. Download **SVG for print** (printers) or PNG. The printed address `/q/CODE` never changes.
4. To change what a printed QR opens, edit the QR code and pick a new destination. No reprint needed.

## Notices, pages and website content

- Content > Notices: category, attachment, pin, schedule (publish at), archive date. Set a course or batch to show the notice inside that LMS course; untick "public" to hide it from the public board.
- Content > Pages: privacy, terms, refund and delivery policies.
- Site settings > Home page: every heading, text and section on/off switch. Wrap words in *stars* to colour them.
- Faculty, success stories, key figures, FAQs, home announcements, career posts, training, research services: all under Content.

## Bulk data entry

Admin > Courses, Books, Resources or QR codes > **Bulk import** (questions: Question bank > Import). Download the Excel or CSV template, fill one row per record, upload. Rows are matched by course code, SKU, resource title or QR code, so uploading the same sheet again updates records. Book stock changes from an import are written to the stock ledger.

## Reports and exports

- Governance > Reports: overview, enrollments by course, all payments (courses, books, training) with status and method filters, students by district and programme, book sales, stock and delivery, exam participation, resources and QR usage, inquiries. Category filters on enrollment, sales and stock reports. Pick a date range and export to Excel or CSV.
- Every list screen with an Export button exports the current filters.

## Governance

- Activity logs: who did what and when (logins, approvals, payment changes, marks, result publication, QR destination changes, settings, exports, backups).
- Backups: see `BACKUP_AND_RESTORE.md`.
- Staff and roles: create accounts, suspend, reset passwords or a lost two-step device.

## Bangladesh operations features

- **One transaction ID, one payment.** A bKash, Nagad, Rocket or bank transaction ID can be used only once across course admissions, book orders and training registrations. A reused ID is refused at submission. On Payment verification, any ID that appears on more than one record is marked **Duplicate** in red. Check it before approving.
- **Device limit.** Settings, LMS and exams, "Devices one student can stay logged in on" (default 2). When a student logs in on a new device, the oldest device is signed out. Students can see their logged-in devices and log out the others from Profile. Set 0 for no limit.
- **Couriers.** On an order, pick a courier (Steadfast, Pathao, RedX, Paperfly, eCourier, Sundarban, SA Paribahan, Janani, Own delivery) and enter the consignment number. Where the courier has a public tracking page, the customer's Track order page shows a direct link.
- **Order confirmation.** Each order has **Call** and **WhatsApp** buttons. WhatsApp opens with a ready message containing the order ID, total, status and tracking. Use them to confirm cash-on-delivery orders before shipping.
- **Invoice.** The grand total is also written in words (lakh and crore), for example "Twelve lakh fifty thousand taka only".
- **Checkout.** Choosing the district sets the delivery zone automatically: Dhaka is inside Dhaka, and every other district is outside Dhaka. The customer can still change it.
- **Facebook Pixel.** Settings, SEO and analytics, Facebook Pixel ID. Once filled, page views are tracked on the public website.
- **Install as an app.** Students can add the website to their phone home screen. It opens on My Learning.
