# Parent registry update

Routing now uses the `school_parent` database. First complete the [parent/child setup guide](PARENT_CHILD_DATABASES.md). The steps below describe school URLs and school-level behavior; their former PHP-map instructions are superseded by parent administration.

# Run two schools from one project

Both hostnames serve the same `index.php`, staff workspace, JavaScript and CSS. Apache passes the hostname to PHP. PHP looks it up in an explicit school registry and selects that school's MySQL database before handling the request. Refreshing the page, opening a deep link, signing in, submitting a form and downloading a file all use the same selection.

## XAMPP on Windows

1. Back up your existing project folder and export the Shahid database in phpMyAdmin. Extract the updated `shahid-school` folder to `C:\xampp\htdocs\shahid-school`. For an existing installation, merge the project files, copying your connection values into the supplied new `config.php` and retaining your original `storage` contents. Initialize `parent.php` on localhost first. The new `config/schools.php` file is required.
2. Start Apache and MySQL. Open each **Setup** URL below from the XAMPP computer. On an existing Shahid database, click **Upgrade this school**. This adds branding and homepage slides and keeps your current staff login, notices and uploaded files. On a fresh school, enter its first administrator name, email and password.
3. Open the two **Website** URLs in separate tabs. Compare the crest, address, homepage headline, notice board, leadership, gallery and About page. Aurora Academy, its contacts, people and records are fictional sample content. The learning photos are illustrations.

| School | Website | Setup | Staff |
| --- | --- | --- | --- |
| Shahid | `http://shahid.localhost/shahid-school/` | `http://shahid.localhost/shahid-school/setup.php` | `http://shahid.localhost/shahid-school/admin.php` |
| Aurora | `http://aurora.localhost/shahid-school/` | `http://aurora.localhost/shahid-school/setup.php` | `http://aurora.localhost/shahid-school/admin.php` |

The original `http://localhost/shahid-school/` opens Shahid. If Apache uses port 8080, put `:8080` immediately after each hostname. If a hostname fails to resolve, open Notepad as administrator, edit `C:\Windows\System32\drivers\etc\hosts`, save these two entries and reopen the URL.

```text
127.0.0.1 shahid.localhost
127.0.0.1 aurora.localhost
```

The default XAMPP document root serves both names. If you already use name-based Apache virtual hosts, add both names as aliases of the virtual host that serves `C:/xampp/htdocs` and restart Apache. If Apache opens another project, check that virtual host's `DocumentRoot`. A hostname that reaches this application but has no registry entry returns HTTP 404.

## Demonstrate the database connection

1. Open both public homepages. In browser developer tools, select **Network → Fetch/XHR**, reload, and open the response to `api/index.php?route=site`. Compare `data.school.name_en`, `data.school.logo_url`, `data.slides` and `data.notices` across the two hosts.
2. Sign in to Aurora's staff URL. Open **Announcements → New announcement**, enter a distinctive title and body, choose **Notice** and **Published**, use today's Bangladesh date and save.
3. Refresh both homepages. Aurora's notice board shows the title. Search Shahid's Notices page for the same title to verify isolation even when the homepage has several other items.
4. In phpMyAdmin, browse `aurora_school.notices` and `shahid_school.notices`. Only Aurora has the new row. Edit it or delete it in Aurora's workspace and refresh to demonstrate the rest of CRUD.
5. In **School settings**, edit the name, address, logo, motto or admission text. Use **Homepage slides** for banner headlines, images and buttons. Public image uploads give you a reusable `api/index.php?route=files/ID` path. Refresh that school's public tab to view the change.

For Postman, import the existing collection and local environment. Duplicate the environment for Aurora and set `base_url` to `http://aurora.localhost/shahid-school/api/index.php`. Use the corresponding school's administrator email/password and run the CSRF and login requests in that environment. The same endpoints are available on each host.

## Where the code and data meet

| Location | Responsibility |
| --- | --- |
| `app/registry.php`, `database/parent-schema.sql` | Parent database maps schools and domains to child databases. `config/schools.php` supplies one-time migration defaults only. |
| `app/school.php`, `app/bootstrap.php` | Resolve the host, select the PDO database, and select storage for sessions and uploads. |
| `app/workflows.php` | `siteEndpoint()` reads settings, branding, published slides, notices, news, leaders, classes and gallery rows from the selected database. |
| `assets/app.js`, `index.php` | Render those records in the shared public layout. The page title, metadata and favicon also use the selected school. |
| `admin.php`, `assets/workspace.js`, `app/resources.php` | Serve one staff interface and handle writes in the active school's database. |
| `database/schema.sql` | Defines the same tables in every school database. `settings` holds school identity and contact data, `branding` holds the logo and school copy, and `slides` holds banner content. |
| `tests/multi_school.py` | Checks two real API origins for distinct identities and for isolated authentication and notice CRUD. |

## Add another school or use real domains

Use **parent.php → Register another child school** and **Add a domain**. The parent database is authoritative after its initial migration. Follow [PARENT_CHILD_DATABASES.md](PARENT_CHILD_DATABASES.md) for registration, new child setup, production domains and database permissions. `config/schools.php` is only the one-time migration source.

Use the setup page or CLI installer for each registered school. The combined `database/database.sql` import remains for a fresh Shahid child database only. Back up the parent registry and each child database with its uploads.
