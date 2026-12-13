# Notice API and dashboard fix — 24 November 2026

The instructions below document the earlier notice-only release. For the current package, follow [MULTI_SCHOOL.md](MULTI_SCHOOL.md) and upgrade the existing Shahid database once.

## Earlier notice-only update

1. Back up your project folder and database.
2. Copy these updated files into the existing `htdocs/shahid-school/` folder, replacing their old versions:
   - `index.php` and `admin.php`
   - `assets/api.js`, `assets/app.js`, `assets/workspace.js`
   - `app/resources.php`
3. Keep your existing `config.php`, database and `storage/` folder. No SQL migration, database re-import or setup reset is needed.
4. Start Apache and MySQL. Open `http://localhost/shahid-school/admin.php` and refresh once.
5. Open Announcements → New announcement. Leave Type as `notice`, Status as `published`, and the publication date as today. Enter the title/body and click **Save & publish**.
6. Open `http://localhost/shahid-school/`. The notice appears in the Notice board. `news` items appear in the News tab. The homepage shows the four newest eligible items; use All notices for older items.

Previously saved drafts stay private. To display an existing draft, edit it, select `published`, choose today or an earlier date, and save. Future publication dates remain scheduled in Bangladesh time.

## Changes

- New admin notices default to Published and today's Bangladesh date. Draft remains available explicitly.
- The save button and success message distinguish publishing, saving a draft and scheduling.
- Successful API mutations notify other tabs on the same project. Public bulletins also refresh when a tab becomes visible or focused and every 15 seconds while visible, including changes made through Postman or another device.
- Refreshes update notice content without replacing contact forms, search input or the full page. Temporary refresh failures preserve the previous successful content until retry.
- Public notice reads use `scope=public`, so even a signed-in administrator sees the same published/due notices as visitors. Admin API reads without this parameter still include drafts and future records.
- GET requests bypass browser caches. Versioned script URLs load the updated code on an existing installation.
- API authentication, CSRF checks, validation and database transactions remain enforced.

## API requests

Use `http://localhost/shahid-school/api/index.php` as the base URL. The bundled Postman collection contains login, token capture, CRUD, dashboard verification and deletion verification.

| Action | Method | Query string |
| --- | --- | --- |
| Create | POST | `?route=notices` |
| Admin list | GET | `?route=notices` |
| Public list | GET | `?route=notices&scope=public&kind=notice` |
| Public detail | GET | `?route=notices/ID&scope=public` |
| Edit selected fields | PATCH | `?route=notices/ID` |
| Replace fields | PUT | `?route=notices/ID` |
| Delete | DELETE | `?route=notices/ID` |
| Public homepage data | GET | `?route=site` |

POST/PATCH/PUT use `Content-Type: application/json`. Mutations require an admin Bearer token; browser cookie writes also require the CSRF token.

```json
{
  "kind": "notice",
  "title": "School announcement",
  "body": "Enter the notice details here.",
  "category": "General",
  "published_at": "2026-11-24",
  "status": "published"
}
```

Set the date to the intended publication date. API clients must explicitly send `status: "published"` to publish; omitting status still creates a draft. The browser form supplies the publication status explicitly.

## Regression checks

Use a disposable installed database. Set `SCHOOL_TEST_API`, `SCHOOL_TEST_EMAIL` and `SCHOOL_TEST_PASSWORD`, then run:

```bash
python3 tests/integration.py --run
python3 tests/notices_api.py
```

The general suite creates records across modules, including immutable receipts. Do not run it against your school's live database.
