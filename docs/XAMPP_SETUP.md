> **Parent/child release:** First follow [PARENT_CHILD_DATABASES.md](PARENT_CHILD_DATABASES.md) to initialize the parent registry and configure the new parent settings. School setup, imports and credentials below apply to the child databases. Saved registry rows supersede the former PHP school/domain map.

# XAMPP setup — Windows

For the two school hostnames, existing database upgrade, and setup of the second school, follow [MULTI_SCHOOL.md](MULTI_SCHOOL.md). The steps below describe the Shahid alias and a fresh install.

## 1. Put the folder in htdocs

After extracting, the folder that contains `index.php`, `setup.php`, `config.php`, `api`, `assets` and `database` must be:

```text
C:\xampp\htdocs\shahid-school
```

Avoid accidentally nesting the project twice. The correct entry URL is:

```text
http://localhost/shahid-school/
```

Do not open `index.php` using a `file:///` URL or VS Code Live Server. Apache must execute the PHP API.

## 2. Start services and connect the database

Start Apache and MySQL in the XAMPP Control Panel. Open `config.php` in VS Code. The provided settings use root, an empty database password, port 3306 and database `shahid_school`.

If MySQL uses port 3307, change **db_port** to `3307`. Do not change the API URL to the MySQL port: Postman connects to Apache/PHP; PHP connects to MySQL.

If Apache uses port 8080, open:

```text
http://localhost:8080/shahid-school/setup.php
```

In Postman change `base_url` to:

```text
http://localhost:8080/shahid-school/api/index.php
```

## 3. Install and create the administrator

First initialize `http://localhost/shahid-school/parent.php` as described in PARENT_CHILD_DATABASES.md. Then open `http://localhost/shahid-school/setup.php`. Enter your name, email and a password of at least eight characters. The installer:

1. Creates the configured database if necessary.
2. Imports the schema and sourced public school content.
3. Hashes your password and creates the first administrator.
4. Closes setup once an administrator exists.

Use the same email/password to log in through the website or Postman. No predefined admin credentials are included.

If your database account cannot create a database, use phpMyAdmin to create `shahid_school` and import `database/database.sql`, then use setup to create the administrator. With a custom database name, update the CREATE/USE lines in the combined SQL file, or use the installer with your edited config.

## 4. Check the connection

Open:

```text
http://localhost/shahid-school/api/index.php?route=health
```

A successful response contains:

```json
{
  "success": true,
  "data": {
    "application": "Shahid Model School & College",
    "school_key": "shahid",
    "version": "5.0.0",
    "database_architecture": "parent-registry/child-school",
    "registry_connected": true,
    "database_connected": true,
    "installed": true,
    "server_time": "..."
  }
}
```

## 5. Open the admin panel

Open `http://localhost/shahid-school/admin.php` and sign in. Choose the module in the left sidebar. Its table and create/edit forms open on the right.

Create actual programs, students and academic records. Student operational tables are empty after installation. The initial ten teacher names and archived notice/news are sourced from the reference site; review them before use.

To test a student login, create the student in **Students & accounts**. You choose the student ID, login email and password. Use either the email or student ID to sign in.

## 6. Import Postman files

Import the collection and environment JSON files from `postman/`. Select the imported environment and fill `admin_email` and `admin_password`. Send the first authentication requests. The token is captured automatically; do not copy the hashed value from phpMyAdmin.

## Common fixes

| Problem | Fix |
| --- | --- |
| 404 for the website | Check the folder name and nesting in htdocs; use the Apache port |
| API returns HTML instead of JSON | Use `/api/index.php?route=...`, verify Apache is running, and confirm the project path |
| Database connection error | Start MySQL; verify host, db_port, username, password and db_name in config.php |
| Could not find driver | Enable `extension=pdo_mysql` in XAMPP's PHP configuration and restart Apache |
| Fileinfo/Ctype unavailable | Enable the bundled Fileinfo/Ctype PHP extensions and restart Apache |
| Invalid/expired token | Send login again; tokens expire after eight hours and logout revokes the current token |
| 403 for a protected API request | Use an administrator token for administration, or a linked student account for private records |
| Browser security-token error | Refresh the page and sign in again; do not use a different origin/port in the same browser session |
| File upload fails | Check folder write access, upload_max_filesize and post_max_size; application limit is 10 MB |
| Empty classes/resources/results | Add and publish actual records in administration; empty tables are intentional |
| Deletion blocked with 409 | The record is still referenced, such as a class used by students or an invoice with receipts |
| Setup says locked | An administrator already exists in this database; log in using that account |

Private uploads and PHP sessions are saved under `storage/`; Apache's supplied `.htaccess` denies direct access. For non-XAMPP hosts, apply equivalent directory-deny rules. Set proper database credentials and HTTPS before exposing a real installation to the internet.
