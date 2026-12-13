# Public visibility scope

For public resource GETs, `scope=public` applies publication rules even when the request carries an admin session or token. Public notices must have `status=published` and `published_at` on or before today in Asia/Dhaka. Admin reads without this scope retain full access. See [NOTICE_CRUD_FIX.md](NOTICE_CRUD_FIX.md) for the current notice workflow.

# REST API and Postman reference

## Base URL and headers

Default reliable URL:

```text
http://localhost/shahid-school/api/index.php?route=RESOURCE
```

The included Postman `base_url` is `http://localhost/shahid-school/api/index.php`. Each request adds `?route=...`. Apache rewrite URLs such as `/api/auth/login` also work when mod_rewrite and overrides are enabled, but rewriting is not required.

| Header | Use |
| --- | --- |
| `Accept: application/json` | JSON API requests |
| `Content-Type: application/json` | JSON POST, PATCH and PUT bodies |
| `Authorization: Bearer {{token}}` | Protected Postman requests |
| `X-CSRF-Token: {{csrf_token}}` | Browser-cookie writes; included in the collection for cookie-jar compatibility |

Do not manually set Content-Type when uploading form-data: Postman supplies the multipart boundary.

## Authentication

### POST auth/login

```json
{"email":"YOUR_ADMIN_EMAIL","password":"YOUR_PASSWORD"}
```

Students can instead send:

```json
{"student_id":"THE_SCHOOL_ASSIGNED_ID","password":"THE_STUDENT_PASSWORD"}
```

Success includes top-level `access_token`, `token_type: "Bearer"`, `expires_at` and `user`. Tokens are random opaque values, not JWTs. The database stores only their hashes.

Post-response script, matching the earlier login-system pattern:

```javascript
if (pm.response.code === 200) {
    const data = pm.response.json();
    pm.environment.set("token", data.access_token);
}
```

The collection inherits Bearer `{{token}}`. Its applicant/student examples use separate token variables. Do not use the password hash or token hash from the database as the Bearer token.

| Method | Route | Access / behavior |
| --- | --- | --- |
| GET | `health` | Database and setup state |
| GET | `site` | Public homepage/bootstrap content and current account if signed in |
| GET | `auth/csrf` | Returns `data.csrf_token` and establishes a browser session |
| POST | `auth/register` | Creates an applicant account: name, email, password; cannot choose a role |
| POST | `auth/login` | Email or student ID plus password |
| GET | `auth/me` | Current signed-in account |
| POST | `auth/logout` | Revokes the current token |
| PATCH | `auth/profile` | Own name/email only |
| POST | `auth/change-password` | `current_password`, `new_password`; revokes other sessions |

Ten failed logins per email/IP in fifteen minutes return 429. Cookie authentication uses HttpOnly/SameSite cookies and a CSRF header for writes. Cross-origin writes are rejected; no broad CORS permission is enabled.

## Standard CRUD

For each resource below:

- `GET resource` lists records.
- `GET resource/ID` reads one record.
- `POST resource` creates a record and returns 201.
- `PATCH resource/ID` updates supplied fields.
- `PUT resource/ID` supplies a replacement representation; required fields must be present and omitted optional fields reset to their defaults.
- `DELETE resource/ID` deletes an unreferenced record.

Public visitors can read only published content. All writes and all private resources require administrator access. A logged-in administrator's reads include drafts. Pages may also be read publicly with `GET pages/SLUG`.

| Resource | Public read | Editable fields (required fields marked *) |
| --- | --- | --- |
| `classes` | Yes | name* |
| `pages` | Published | slug*, title*, subtitle, body, status |
| `notices` | Published and publication date reached | kind (notice/news), title*, body*, category, published_at*, status |
| `teachers` | Published | name*, designation*, department, email, phone, image_url, published |
| `leaders` | Published | name*, title*, summary, body, image_url, sort_order, published |
| `programs` | Active | class_id*, department, session_year*, shift*, medium*, residence, application_fee, opens_on*, closes_on*, active |
| `students` | Admin only | student_id*, name*, class_id*, section, shift*, medium*, guardian_name, phone, address, dob, active; email/password required when creating the linked account |
| `attendance` | Admin only | student_id*, date*, status, note |
| `resources` | Published | title*, type, class_id*, department, session_year*, week_no, file_id*, published |
| `routines` | Published | type, class_id*, department, session_year*, term, shift*, medium*, day_of_week, date, subject*, start_time*, end_time*, published |
| `lessons` | Published | title*, class_id*, department, subject*, youtube_id*, published |
| `gallery` | Published | title*, image_url*, caption, published |
| `exams` | Admin only | name*, session_year*, class_id*, published |
| `results` | Admin only | student_id*, exam_id*, subject*, full_marks*, marks*, grade |
| `invoices` | Admin only | student_id*, title*, amount*, due_date* |

`student_id` has two meanings determined by the resource: on a student record it is the school-assigned identifier string; on attendance/results/invoices it is the numeric primary key of the student row. Postman stores that numeric value as `{{student_id}}`, and the login identifier separately as `{{student_number}}`.

Allowed resource types: `weekly-syllabus`, `question`, `answer`, `syllabus`. Routines use `class` or `exam`; class rows require day_of_week, exam rows require date and term. Marks cannot exceed full_marks, and the student's class must match the exam. Grades are entered according to the school's approved policy; no invented GPA is calculated.

List query parameters: `page` (default 1), `limit` (default 25, maximum 100), `q` for title/name search, and applicable field filters such as `type`, `kind`, `class_id`, `student_id`, `exam_id`, `session_year`, `department`, `shift`, `medium`, `term`, `date`.

### Example: create a notice

```http
POST /shahid-school/api/index.php?route=notices
Authorization: Bearer YOUR_ACCESS_TOKEN
Content-Type: application/json
```

```json
{
  "kind": "notice",
  "title": "YOUR_APPROVED_NOTICE_TITLE",
  "body": "YOUR_APPROVED_NOTICE_TEXT",
  "category": "Academic",
  "published_at": "2026-11-16",
  "status": "published"
}
```

Save the created ID in Postman:

```javascript
if (pm.response.code === 201) {
    pm.environment.set("notice_id", pm.response.json().data.id);
}
```

Then GET/PATCH/PUT/DELETE `notices/{{notice_id}}`. A database change appears on the website after a refresh or navigation; both use the same table.

## Admissions

| Method | Route | Behavior |
| --- | --- | --- |
| POST | `applications` | Signed-in user submits to an active, currently open program |
| GET | `applications` | Own applications; admins can read all and filter by status |
| GET | `applications/ID` | Own record or administrator |
| PATCH | `applications/ID` | Admin review: status and/or admin_note |
| DELETE | `applications/ID` | Withdraws a pending own application; admin may withdraw any. Keeps the record. |

Submission fields: program_id, student_name, dob, optional gender, guardian_name, phone, email, address. The server assigns user_id, reference and pending status; clients cannot forge them. One application per account/program is enforced. Allowed statuses: pending, accepted, rejected, withdrawn.

Approving an application does not create student credentials automatically. Use the administrator's Students & accounts section to enroll the student separately.

## Private student portal

| GET route | Returned data |
| --- | --- |
| `me/dashboard` | Own account, linked student profile, own applications and attendance counts |
| `me/attendance` | Own most recent 366 attendance records |
| `me/exams` | Published examinations for the student's class |
| `me/results` | Only this student's published results; optional exam_id filter |
| `me/invoices` | Own invoices with paid_amount |
| `me/payments` | Own recorded receipts |

Student identity is derived from the authenticated account, not a supplied student_id query parameter. Applicant accounts have no enrolled student profile until an administrator creates one.

## Contact messages

- Public `POST messages`: name, email, subject, body. Returns a saved reference ID.
- Admin `GET messages` / `GET messages/ID`.
- Admin `PATCH messages/ID`: status = unread, read or archived.
- Admin `DELETE messages/ID`.

Messages are stored in the database and shown in the administration inbox. No external email is sent. The endpoint rate-limits submissions per IP.

## Uploads and downloads

- Admin `POST files` with multipart form-data: `file`, `is_public` (`1` or `0`).
- Success returns `data.id`, `data.url`, MIME type and size.
- Admin `GET files` lists uploaded-file metadata.
- `GET files/ID` streams a public file; private files require administrator access.
- Allowed types: JPG, PNG, WebP, PDF, TXT, CSV, MP3, OGG. Maximum 10 MB.

The server chooses random stored filenames and checks actual MIME types. Published resources must use public files. New upload visibility should be chosen before publishing; no file-visibility mutation endpoint is exposed.

## Invoices and payments

- Administrator invoice CRUD is available until payments have been recorded.
- Admin `POST payments`: invoice_id, amount, method, reference, received_at.
- Admin `GET payments` / `GET payments/ID`.
- Payment receipts cannot be edited or deleted through the API.
- Positive amounts, duplicate references per invoice and outstanding balances are checked inside an invoice-locking database transaction.
- The invoice status becomes partial or paid automatically. Client-supplied paid status is rejected.

These endpoints record funds already received; they do not execute a bank/card/MFS transaction. A real gateway is a separate integration.

## Other administration

- Every request uses the school mapped to its hostname. Use the same host for login, files, dashboard and mutations.
- `GET site` includes the active school settings and its published homepage slides in display order. `GET health` includes `school_key`.
- `slides` supports public published reads and admin CRUD. Manage headlines, descriptions, images, buttons, order and publication status in **Homepage slides**.
- `GET settings` includes `logo_url`, `motto` and `admission_copy` and is public; `PATCH settings` / `PUT settings` is admin-only.
- `GET dashboard` returns actual record counts to administrators.
- `GET audit` returns the latest 100 administrative audit events.

## Responses

```json
{"success":true,"data":{},"meta":{"page":1,"limit":25,"total":0,"pages":0}}
```

`meta` is supplied on paginated lists. Authentication login instead returns its token fields at the top level.

```json
{"success":false,"message":"Validation failed","errors":{"field":"Reason"}}
```

| Status | Meaning |
| --- | --- |
| 200 | Read/update/delete/auth success |
| 201 | Created record/upload |
| 400 | Invalid JSON |
| 401 | Missing/invalid/expired login |
| 403 | Role, ownership or CSRF/origin restriction |
| 404 | Missing record or endpoint |
| 405 | Unsupported method |
| 409 | Duplicate or referenced record; closed admission program; immutable paid invoice |
| 413 | Request/file too large |
| 415 | JSON Content-Type required |
| 422 | Invalid field values or relation |
| 429 | Rate limit |
| 503 | Database unavailable or setup incomplete |

Official references used: [PHP password hashing](https://www.php.net/manual/en/function.password-hash.php), [PHP password verification](https://www.php.net/manual/en/function.password-verify.php), [Postman environment variables](https://learning.postman.com/docs/use/send-requests/variables/environment-variables/).
