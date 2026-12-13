# Parent database + child school databases

One PHP project serves multiple schools. A new `school_parent` database stores parent organizations, schools, domains, database mappings and separate parent administrator accounts. The hostname is resolved through this parent registry to select a child school database. Both schools share the public template, staff workspace and REST API. Shahid keeps its existing data. Aurora Academy is a fictional second school with its own identity, slides, people and notices.

## Parent/child database update

Start with **http://localhost/shahid-school/parent.php** to create the parent registry and its separate administrator. Then open each child school’s setup page and install or upgrade it. Existing child accounts and records are retained. Use the supplied new `config.php`, copying in your previous connection values if needed. See **[PARENT_CHILD_DATABASES.md](docs/PARENT_CHILD_DATABASES.md)** for complete XAMPP steps, the database relationship, adding schools, production configuration and evaluator demonstration.

## Campus frontend update

Copy the updated application over the existing XAMPP project, using the new configuration file with your local connection values and retaining uploaded files. With Apache and MySQL running, open each school's setup URL below. Select **Upgrade this school** on an existing installation. This records the template update once and adds school-specific academic wing pages. On Shahid it changes the previous default English name to **Shahid High School & College**. A customized English name is preserved. On a fresh installation, use the setup page to create the administrator as usual.

Use **School settings** for the crest, identity and motto, **Homepage slides** for the hero, and **Institutional pages** for the About text and academic cards. Published pages with slugs beginning with `wing-` appear in the academic grid. Teachers, published notices and gallery rows supply the homepage totals. The sports photograph illustrates cricket. School event and leadership photographs come from the active database.

The utility strip, dropdowns, search, carousel, public sections, inner page styling and footer use the shared campus design. The hero supports arrow keys, pagination and play/pause. Automatic rotation pauses while the hero has pointer or keyboard focus and starts disabled for reduced-motion visitors. Messages sent from the footer appear in that school's staff inbox.

## Run both websites in XAMPP

1. Extract `shahid-school` into `C:\xampp\htdocs`. For an update, first back up the existing folder and database, then merge the project files, copy your connection values into the new `config.php`, and retain `storage/` contents.
2. Start Apache and MySQL. First initialize **http://localhost/shahid-school/parent.php**, then open each school setup URL. Choose **Upgrade this school** for an existing Shahid installation. For each new school, create its administrator.
3. Open the two public URLs. Add `admin.php` to either public URL to manage that school.

| School | Public URL | Setup URL | Default database |
| --- | --- | --- | --- |
| Shahid | `http://shahid.localhost/shahid-school/` | `http://shahid.localhost/shahid-school/setup.php` | `shahid_school` |
| Aurora | `http://aurora.localhost/shahid-school/` | `http://aurora.localhost/shahid-school/setup.php` | `aurora_school` |

See [the multi-school guide](docs/MULTI_SCHOOL.md) for Windows hostname setup, a two-tab evaluator demo, the code-to-table map and adding another school. The original `http://localhost/shahid-school/` remains a Shahid alias. Default database settings use 127.0.0.1, port 3306 and the local XAMPP root account. Use PHP 8.1+ with PDO MySQL, Fileinfo, Ctype and Sessions.

## What is connected

- Real login/logout, applicant registration, account updates and password changes
- Database-backed opaque Bearer tokens with expiry and logout revocation
- Administrator CRUD for notices/news, pages, teachers, leadership, classes, programs, students, attendance, resources, schedules, lessons, gallery, examinations, results and invoices
- Administrator review of submitted applications and a saved contact-message inbox
- Student accounts created by an administrator, with private attendance, results, invoices and receipts
- Applicant accounts that submit applications and read only their own applications
- File uploads and controlled API downloads
- Payment-receipt recording with balance checks and duplicate-reference protection
- An activity log for administrative changes
- An 81-request Postman collection and environment with token/record-ID scripts

On a fresh installation, private operational tables start empty. No fabricated student, GPA, admission cycle, message, timetable, meal plan, fee or payment is inserted. In Shahid, only the public school identity, classes, staff names, leadership summaries and source archive media/notices are retained. Empty institutional pages can be filled in the admin panel.

## Set up school data

1. **School settings:** verify names, contacts and approved payment instructions.
2. **Institutional pages:** add approved history, committee, meals, labs, library and admission information; publish when ready.
3. **Admission programs:** choose a class, year, shift, medium, fees and opening/closing dates. Only active programs inside their date window accept submissions.
4. **Students & accounts:** create a student ID, email, password and class. This creates the linked login account in the same transaction.
5. **Attendance / examinations / results:** enter actual records. Students see only their own results after the examination is published.
6. **File uploads:** upload an approved file first; copy its ID into a resource or its API URL into a gallery/portrait field. Published resources require public uploads.
7. **Messages inbox:** read submissions from either contact form. A successful form submission means it was saved in MySQL; no email delivery is claimed.
8. **Invoices / payment receipts:** issue invoices and record money already received. The system calculates paid/outstanding balances. It does not transfer money or provide a payment-gateway checkout.

Applicant registration does not grant access to an existing student's records. Only an administrator can create and link an enrolled student account. Accepting an admission application records a decision; it does not automatically create a student account or collect a fee.

## Postman, like the login-system project

Import both files from `postman/`:

- `Shahid_School_API.postman_collection.json`
- `Shahid_School_Local.postman_environment.json`

Select **Shahid School — Local XAMPP** as the active environment. Set `admin_email` and `admin_password` to the account you created in setup.

Default API URL:

```text
http://localhost/shahid-school/api/index.php
```

Send **Get CSRF token**, then **Admin login — auto-save Bearer token** in folder 01. The login response contains `access_token`; its post-response script sets `token` automatically. Protected requests inherit **Bearer `{{token}}`**.

```javascript
if (pm.response.code === 200) {
    pm.environment.set("token", pm.response.json().access_token);
}
```

Creation requests save `notice_id`, `student_id`, `program_id` and other IDs automatically. Student and applicant workflows keep separate `student_token` and `applicant_token` values so they do not overwrite your main administrator token.

The requests are examples that **write real database records** when sent. Use a separate database for collection runs; the payment workflow deliberately creates immutable receipts. Folder 11 needs a local file selected in Body → form-data → file. See [docs/API.md](docs/API.md) for endpoints, request bodies, headers, permissions and status codes.

## Project layout

| Path | Purpose |
| --- | --- |
| `index.php` | Website entry point |
| `admin.php` | Dedicated staff workspace |
| `assets/workspace.js` | Staff navigation, dashboard, tables and right-hand editors |
| `parent.php` | Parent administrator console |
| `database/parent-schema.sql` | Parent registry schema |
| `app/registry.php` | Central database connection, migration and registration |
| `bin/install-parent.php` | CLI parent registry installation |
| `bin/install.php` | CLI installation on a production database |
| `setup.php` | One-time localhost installer and initial owner account |
| `config.php` | Database connection and application settings |
| `api/index.php` | REST router; works with a `route` query parameter |
| `app/bootstrap.php` | PDO, JSON responses, authentication, cookies, CSRF and shared helpers |
| `app/resources.php` | Allowlisted CRUD fields, validation and SQL operations |
| `app/auth.php` | Registration, login/logout and account endpoints |
| `app/workflows.php` | Admissions, private portal, inbox, uploads and payment recording |
| `assets/api.js` | Browser HTTP client, used by every form and data screen |
| `assets/admin.js` | Administrator form definitions |
| `assets/app.js` | Website/page rendering and event handlers |
| `assets/data.js` | Navigation labels only; no operational records |
| `assets/style.css` | Responsive layout, styles and print rules |
| `database/schema.sql` | Table definitions |
| `database/seed.sql` | Sourced school identity/content; no user accounts |
| `database/database.sql` | Combined phpMyAdmin import file |
| `storage/` | Runtime uploads and sessions, blocked from direct HTTP access |
| `postman/` | Importable collection and environment |
| `tests/integration.py` | Real API integration checks for a disposable database |
| `docs/` | Setup, API reference, database mapping, source audit and validation |

Browser login uses an HttpOnly cookie. Postman uses the returned Bearer token. Passwords are hashed with PHP `password_hash`; only SHA-256 token hashes are stored in `api_tokens`. The browser does not store auth tokens or school records in localStorage.

The source archive contains no installed database, test accounts, uploaded test files, session files or access tokens. You create your own installation. The previous static hosting service does not run this PHP/MySQL application; use XAMPP or a PHP/MySQL-compatible host.

## Verification

See [release validation](docs/VALIDATION.md) for the checks run on this release.
# Aurora-Academy-School-Management-System
