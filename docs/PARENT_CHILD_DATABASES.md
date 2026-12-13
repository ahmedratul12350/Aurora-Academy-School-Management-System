# Parent database and child school databases

This release implements a **central registry plus a database per school**. The parent database is `school_parent`. Its registry associates each child database with a school, parent organization and hostname. MySQL databases are separate schemas on the same server; they are not physically nested inside each other. phpMyAdmin will show three databases beside one another. Their parent/child relationship is stored in registry rows.

`parents` means the organizations operating schools. Student guardians remain in the existing child school records; they are unrelated to the central `parents` table.

## Start in XAMPP

1. Back up the existing school databases and project folder. Merge this project's `shahid-school` folder into `C:\xampp\htdocs\shahid-school`, retaining your existing `storage/` files.
2. Start Apache and MySQL. Configure the connection in the supplied `config.php`. If your old file contains custom credentials, copy those values into the new file; the new `parent_db_*` settings are required. By default both registry and child connections use local XAMPP root with an empty password.
3. Open **http://localhost/shahid-school/parent.php**. Enter your organization name and create a **separate parent administrator** with a password of at least 12 bytes. There are no default administrator credentials. This creates `school_parent` and imports the existing school/domain mapping without changing the child databases.
4. Open **http://shahid.localhost/shahid-school/setup.php**. Select **Upgrade this school** for an existing installation. Existing staff accounts, notices and other school records are retained. On a fresh installation, create the first school administrator.
5. Do the same at **http://aurora.localhost/shahid-school/setup.php**. Each child school has its own staff administrator.
6. Open either school website and sign in at that school's `admin.php`. Use `parent.php` on localhost for parent administration.

If your browser cannot resolve the school names, add these entries to `C:\Windows\System32\drivers\etc\hosts` using an administrator text editor:

```text
127.0.0.1 shahid.localhost
127.0.0.1 aurora.localhost
```

Use your Apache port in all URLs if it differs from 80. A school website returns 503 until the parent registry is set up. Do not import `parent-schema.sql` into a child database. The parent installer creates its own database and all its metadata.

## What belongs where

| Database | Tables / purpose |
| --- | --- |
| `school_parent` | `parents`: organizations; `schools`: child schools with `parent_id`; `school_domains`: unique hostnames with `school_id`; `school_database_registry`: one unique database and storage path per school; `admins`: parent administrator logins; `registry_events`: central changes; `parent_login_attempts`: sign-in throttling |
| `shahid_school` | Existing Shahid `users`, `settings`, `branding`, `slides`, `notices`, `teachers`, `students`, `attendance`, admissions, resources, examinations, invoices, receipts and other school tables |
| `aurora_school` | The same table structure with Aurora's separate records |

The browser hostname is looked up with a prepared query in the parent database. The application checks that the domain, school and parent organization are active, obtains the registered child database, and opens that child PDO connection. Unknown, disabled and suspended hosts return 404. If the registry is unavailable, requests return 503 without falling back to another school. Hostnames supplied through forwarded-host headers and school names supplied in query parameters do not select a database.

Database names and storage paths must be distinct. The parent database name and MySQL system database names cannot be used for a child. Credentials stay in server configuration and are not stored in registry rows. This release supports one database server with shared child connection credentials and separate optional registry credentials.

## Parent administration

The parent account is a network owner account with access to every organization listed in the registry. Parent organizations group schools; they do not create separate parent-level user permissions. School staff accounts are local to their child databases and cannot log into the parent console. Parent sessions use a separate cookie name and storage directory.

The left sidebar links to child schools, domains, organizations and recent central activity. You can:

- Register a new child school under an organization.
- Add a hostname to a school, or disable and re-enable an existing hostname.
- Suspend or activate a school, or suspend all children of an organization.
- Change the school label shown in the registry. The public identity is still managed in that school's **School settings**.
- Review the activity trail for registry mutations.

Suspension blocks public and staff/API requests, including existing authenticated sessions. It preserves database records. Schools and organizations are not deleted through this console. Database mappings are immutable through the console to avoid accidentally pointing a school at another school's records. Deliberate database moves require a backup, data migration and an operator's registry update.

## Add a third school

1. In `parent.php`, choose **Register another child school**. Enter the organization, school name, unique key, unique database name and first hostname, for example `example.localhost`. Keep **Local development hostname** selected for a local-only alias.
2. Map that hostname to `127.0.0.1` in the Windows hosts file.
3. Open `http://example.localhost/shahid-school/setup.php` and create its school administrator. XAMPP creates the registered child database, imports the shared school schema and inserts its name. New schools start without fabricated teachers, students, admissions or notices.
4. Manage its public settings, pages and other records through its own `admin.php`.

In production, provision the child database and installation permissions first, then run `bin/install.php` with `SCHOOL_KEY` set to the registered key. Map DNS and Apache virtual hosts to this project's directory. Real domains should have **Local development hostname** unchecked.

After initial migration, `config/schools.php` is not consulted during normal school requests. Add schools and domains through the registry. Editing the old PHP map or domain environment variables after migration does not override saved routing.

## Production configuration and installation

Use the current supplied `config.php` and configure these settings in addition to the existing child DB credentials:

| Environment variable | Meaning |
| --- | --- |
| `SCHOOL_PARENT_DB_NAME` | Parent database, default `school_parent` |
| `SCHOOL_PARENT_DB_USER` | Registry connection account; falls back to `SCHOOL_DB_USER` |
| `SCHOOL_PARENT_DB_PASSWORD` | Registry password; falls back to `SCHOOL_DB_PASSWORD` |
| `SCHOOL_PARENT_ADMIN_HOSTS` | Exact hostnames allowed to serve `parent.php`, comma-separated; required in production |
| `SCHOOL_PARENT_ADMIN_NAME` | Initial parent administrator name; CLI installer only |
| `SCHOOL_PARENT_ADMIN_EMAIL` | Initial parent administrator email; CLI installer only |
| `SCHOOL_PARENT_ORGANIZATION` | Initial organization label; CLI installer only |

The registry uses `SCHOOL_DB_HOST` and `SCHOOL_DB_PORT`, as do the children. Default development parent-console hosts are localhost, 127.0.0.1 and [::1]. In production set a dedicated administration hostname, configure HTTPS and map it to the same project. Web-based first-time parent installation is disabled in production.

Provision an empty parent database with your database host's tools. In an installation shell with registry schema privileges and the initial parent administrator environment set, pipe the initial password into:

```bash
php bin/install-parent.php
```

For local CLI installation with database-creation privileges, use `php bin/install-parent.php --create-database`. The CLI installer can be rerun safely; it does not reset parent accounts, routing, suspended statuses or child data.

Then run the existing child CLI installer for each registered school. It imports the child schema only when needed and marks its registry installation timestamp. No cross-database foreign keys are required: relationships among parent organizations, schools, domains and database records use foreign keys inside the parent registry. Operational foreign keys remain inside each child database.

Use separate credentials by deployment role:

- School-serving PHP workers need SELECT on parent metadata (`parents`, `schools`, `school_domains`, `school_database_registry`) and the existing child runtime CRUD permissions.
- The parent admin PHP worker needs SELECT/INSERT/UPDATE/DELETE on parent tables, but no child record access. Parent setup additionally needs schema/database creation privileges.
- Child upgrade/installation needs child schema privileges and UPDATE on `school_database_registry.installed_at`, with SELECT access to routing metadata.

Where one PHP process/configuration serves both the parent console and schools, its registry account needs the combined parent-console permissions. Separate virtual-host PHP pools can use separate environment credentials. Remove installation schema privileges from runtime accounts after setup.

Back up the parent database as well as every child database and its matching uploads. Restore them consistently. Protect registry database writes: a network owner can affect domain routing for every school.

## Demonstrate it to your evaluator

1. Open `parent.php` and show Shahid and Aurora under the same parent organization with different registered child databases.
2. In phpMyAdmin, select `school_parent` and run:

```sql
SELECT p.name AS parent_organization, s.school_key, s.name AS school,
       r.database_name AS child_database, s.active,
       d.hostname, d.local_only, d.active AS domain_active
FROM parents p
JOIN schools s ON s.parent_id=p.id
JOIN school_database_registry r ON r.school_id=s.id
LEFT JOIN school_domains d ON d.school_id=s.id
ORDER BY s.id,d.hostname;
```

3. Create a published notice in Aurora's staff workspace. Show the saved row in `aurora_school.notices`, its public homepage/API response, and its absence from Shahid.
4. Suspend Aurora in the parent console. Its website and API return 404; Shahid stays available. Activate Aurora and show its existing notice again.
5. Show that a school's credentials do not sign into the parent console and a Shahid Bearer token does not authorize Aurora requests.

The existing Postman collection continues to work per school. `GET health` now reports `database_architecture: parent-registry/child-school` and `registry_connected: true`. It does not expose database credentials or registry database names to visitors. Registry administration uses the authenticated parent console; it is not exposed as public school CRUD endpoints.

## Key code locations

| File | Responsibility |
| --- | --- |
| `database/parent-schema.sql` | Central parent, school, domain, database and admin tables |
| `app/registry.php` | Registry connection, validation, initial migration, registration |
| `app/school.php` | Host → active parent/school/domain → child database resolution |
| `app/bootstrap.php` | Opens the resolved child connection for the existing website/API |
| `parent.php`, `app/parent-admin.php`, `assets/parent.css` | Separate parent console, sign-in, CSRF-protected forms and activity trail |
| `app/install.php`, `setup.php` | Existing child setup/upgrades, with registry installation tracking |
| `bin/install-parent.php` | CLI parent registry installation |
| `config/schools.php` | One-time migration input for the two existing schools |
