# Parent registry release validation · 30 November 2026 (Dhaka)

Verified locally using PHP 8.4.28 and MariaDB 11.8.9 on disposable databases.

- Created a legacy Shahid installation with the previous release and a saved notice, then installed the parent registry and upgraded Shahid. The original administrator and notice remained available.
- Installed a fresh Aurora child through the web setup form.
- All **70 existing API integration assertions** and **37 notice regression assertions** passed.
- The existing two-school suite passed: different identities/logos, cross-school token rejection, and isolated notice create/read/update/delete.
- The new `tests/parent_registry.py` passed against the real HTTP/PHP/MySQL stack: separate parent authentication, school-credential rejection, CSRF, third-child registration/setup, duplicate database and hostname rejection, dynamic domain resolution, school/organization/domain suspension, unknown and malformed hosts, parent-console host restrictions and logout.
- Fresh CLI parent installation with a maximum-length database name passed, including the bounded installation lock.
- Repeated parent and child CLI installers preserved the installed registry and accounts. Targeted follow-up checks confirmed that parent passwords preserve leading/trailing spaces and unavailable registry / unknown school CLI invocations exit with failure status.
- Before parent setup, a school request returned 503 instead of falling back to a child database.

The new parent console was exercised over HTTP; a headless browser check could not run because the environment’s Chromium executable was incomplete. The exact Windows XAMPP distribution was not available. The implementation uses PHP 8.1+ syntax, PDO MySQL and MySQL/MariaDB-compatible SQL. Existing frontend validation below is historical; the public campus design was not changed by this release. No live domain, external hosting or user database was modified.

To repeat the new parent-console suite, set `PARENT_TEST_URL`, `PARENT_TEST_EMAIL`, `PARENT_TEST_PASSWORD` and optionally `SCHOOL_TEST_EMAIL`/`SCHOOL_TEST_PASSWORD`, then run `python tests/parent_registry.py` on disposable databases. This test creates a parent organization and a third child database and leaves them for inspection. Use the existing integration, notices and multi-school tests as documented below for school workflows.

---

# Campus frontend verification

The refreshed application was exercised on Apache, PHP 8.4 and MariaDB with separate Shahid and Aurora databases. Chromium checks covered desktop and mobile layouts, the sticky header, search, navigation, carousel controls, reduced motion, scroll reveals, academic wing details, the campus gallery and the footer contact submission. A notice published through Aurora's staff workspace appeared on Aurora's homepage only. Also checked the admissions, timetable, results, gallery, notices, news and sitemap routes. Fresh installations produced four Shahid academic wing pages and one Aurora page. The guarded upgrade was also exercised on existing databases. The carousel advanced automatically, and no horizontal overflow was measured at widths of 320, 390, 768, 1100 and 1440 CSS pixels. The two-school isolation suite, 37 notice assertions and 70 API integration assertions passed on the revised code.

---

# Multi-school release verification · 30 November 2026

Verified on local Apache 2.4, PHP 8.4, MariaDB 11.8 and headless Chromium. The test deployment used the same project subdirectory under two hostnames, as in the XAMPP instructions.

| Check | Observed result |
| --- | --- |
| Existing Shahid database | Imported the original archive's database schema and seed, added an administrator and a notice, and ran the web upgrade. The administrator could still log in and the existing notice appeared on the homepage. |
| Fresh Aurora database | Created Aurora and its own administrator through the setup form. Re-running the CLI installer recognized the completed installation. |
| Browser | Both school tabs loaded their own crests, hero photos and headlines. Both carousels advanced. Aurora's About page showed its database title. A mobile viewport displayed the navigation toggle. |
| Staff and publishing | Signed into Aurora in a browser and opened Shahid in the same browser context. Shahid still showed its sign-in form. Published an Aurora notice in the staff interface and confirmed that only Aurora's homepage displayed it. |
| Settings and slides | Changed Aurora's name and motto through its API and checked both the public header and staff sign-in screen. Shahid's settings stayed intact. Hiding every Aurora slide produced a working school-name banner. |
| API isolation | The two hosts reported different school keys and settings. A Shahid administrator's token received HTTP 401 on Aurora. Created, edited and deleted a notice on one host and queried both school feeds. Unregistered hosts returned 404 on the homepage, setup, staff page and API. |
| Existing features | All 70 integration assertions and 37 notice regression assertions passed against the updated Apache/PHP/MySQL-compatible API. |
| Packaging | PHP and JavaScript syntax checks, Postman JSON parsing and ZIP integrity checks passed. Session files, test records, test uploads and database passwords are excluded. |

To repeat the cross-school regression, set `SCHOOL_TEST_API`, `SCHOOL_TEST_EMAIL`, `SCHOOL_TEST_PASSWORD`, `AURORA_TEST_API`, `AURORA_TEST_EMAIL` and `AURORA_TEST_PASSWORD` for two disposable installations. Run `python tests/multi_school.py`. For a browser demonstration, use [MULTI_SCHOOL.md](MULTI_SCHOOL.md).

---

# Notice CRUD fix validation — 24 November 2026

Current checks ran locally against a disposable database using PHP 8.4.27 and MariaDB 11.8.6. No test accounts, credentials, database contents, sessions or uploaded test files are included in this archive.

- **70 existing integration assertions passed** across API authentication, role checks, CRUD, admissions, uploads, payments and CSRF.
- **37 new notice API assertions passed** covering create/read/PATCH/PUT/delete, homepage feeds, draft/future-date visibility, admin public scope, notice/news separation, validation and unauthorized writes. Re-run with `tests/notices_api.py` against a disposable database.
- **JavaScript DOM tests with the real HTTP API passed** using jsdom: admin form creation with Published selected, edits appearing in the homepage feed, hiding drafts, republishing, deleting an open public detail, mutation notification payloads and preserving typed contact/search input. Cross-tab storage events were dispatched by the test harness.
- All PHP files passed syntax checks; the three changed JavaScript files passed Node syntax checks. Postman JSON and final ZIP integrity were validated.

A full Chromium end-to-end test could not run because the execution environment blocked its required local socket. Visual layout and native cross-tab event delivery were not browser-verified in this update. The historical validation notes below describe previous releases, not checks repeated for this patch.

See [NOTICE_CRUD_FIX.md](NOTICE_CRUD_FIX.md) for deployment steps; no database migration is required.

---

# Release 3 validation

Tested 19 November 2026 with a disposable database. The archive excludes test records, sessions, uploads and passwords.

| Area | Verified |
| --- | --- |
| Database and API | All 70 integration assertions passed with PHP 8.4.24 and MariaDB 10.4.32, including role restrictions, public/private records, uploads, admissions, financial records and cookie CSRF checks. |
| Public site | Chromium at 1440 × 950 and 390 × 844. Loaded the local hero image, navigated the carousel, switched bulletin tabs and opened an archive photo. Checked for horizontal overflow on mobile. |
| Staff workspace | Signed in using a legacy admin link. Confirmed the desktop sidebar sits left of the record area. Created a draft, edited it to published, opened the gallery using mobile navigation, signed out and checked the announcement on the public homepage. |
| Local installer | Installed the schema and created an administrator using the XAMPP-style browser installer against a fresh staging database. |
| Production installer | Created the initial owner with the CLI on a preprovisioned database under a dedicated DB user. Repeated the command and confirmed it preserved the existing installation. |
| Apache | Tested public and staff pages, images, direct and rewritten API routes under /shahid-school/, access restrictions on internal paths, the disabled production web installer and Secure cookies. |
| Release | PHP lint, JavaScript syntax, Postman JSON parsing and ZIP integrity checks. |

Live DNS, publicly trusted TLS and the target hosting account require configuration on the selected host.

---

# Version 2.0 validation

Completed 16 November 2026.

The implementation was run against **PHP 8.4.27 and MariaDB 11.8.6**. The installer created a fresh database and initial administrator. A second full test run after the final backend changes again passed **70 integration assertions**.

Validated behavior:

- Real PDO/MySQL connections, schema import and initial owner creation
- Login by email and school-assigned student ID
- Real opaque Bearer tokens and logout revocation
- Rejection of invalid login and attempted role escalation
- Administrator-only CRUD and private student directory restrictions
- Notice creation, PATCH, PUT, public publishing and DELETE
- Database-backed teacher search and updates
- Admission programs, applicant accounts, submissions and administrator review
- Student/account creation in one transaction
- Attendance records and duplicate-date rejection
- Draft examination privacy and own published results only
- Marks validation and prevention of cross-student result access
- Actual multipart upload, public file streaming and resource publication
- Contact-message persistence and inbox updates
- Invoice balances, duplicate payment references and overpayment rejection
- Partial/paid status updates and protection of paid invoices/immutable receipts
- Browser-cookie CSRF checks and cross-origin write rejection
- JavaScript and PHP syntax checks

Browser checks used the actual PHP/MySQL backend: homepage data loaded, teacher search displayed the matching stored teacher, admission showed an honest empty state, and the contact form returned a saved database reference. Authentication and administrative CRUD were exercised through the HTTP integration harness; no real user credentials were used in browser testing.

Both Postman files were parsed as JSON, and their embedded scripts were syntax checked. The collection contains 81 requests. It was not run inside the Postman desktop UI; the equivalent core routes were tested by the integration harness. File-upload requests require a selected local file.

The exact Windows XAMPP distribution was not available in the execution environment. Compatibility targets PHP 8.1+ and MySQL/MariaDB using standard PDO and portable SQL; supplied setup instructions cover XAMPP paths and service ports. External YouTube playback and real financial gateway execution were not part of testing. Payments here are records of already received funds.

The delivered ZIP excludes all test databases, administrator test credentials, uploaded test fixtures, PHP sessions, setup runtime files and access tokens. Only actual sourced public content is seeded; private operational tables are empty until the owner adds records.
