> **Parent/child release:** First follow [PARENT_CHILD_DATABASES.md](PARENT_CHILD_DATABASES.md) to initialize the parent registry and configure the new parent settings. School setup, imports and credentials below apply to the child databases. Saved registry rows supersede the former PHP school/domain map.

# Deploy Shahid Model School & College

The public site opens at `/` and the dedicated staff workspace at `/admin.php`. Both also work under a directory such as `/shahid-school/`. Staff select **Announcements → New announcement**, enter the title, body and publication date, and choose **Draft** or **Published**. A published notice appears for visitors on or after its publication date in Dhaka time. Choose **News** to publish in the news tab.

## Upgrade the existing XAMPP installation

Back up the database and project folder. Merge the new code, copy your connection values into the supplied new `config.php`, retain `storage/` contents, initialize `parent.php` on localhost, then open the Shahid setup page and choose **Upgrade this school**. Complete setup separately at Aurora's hostname. The exact URLs and a walkthrough are in [MULTI_SCHOOL.md](MULTI_SCHOOL.md).

## Production host

Use a PHP-capable Apache 2.4 host with a maintained PHP 8.x release (8.1 minimum syntax), PDO MySQL, Fileinfo, Sessions, Ctype and a MySQL or MariaDB database. The application needs persistent disk storage for uploaded files. Allow the included Apache `.htaccess` rules, use `index.php` as the directory index and enable the PHP handler. Enable `mod_headers` and `mod_rewrite` for headers and optional pretty API URLs. The browser and Postman collection use the query-string API by default.

1. Provision a separate UTF-8 database for each school and grant the configured account access to the intended school databases. Grant schema creation rights for installation. The running application needs SELECT, INSERT, UPDATE and DELETE on that database. Use a private or local database connection.
2. Copy the contents of `shahid-school/`, including its `.htaccess` files, into the intended virtual host or subdirectory. Make `storage/` writable by the PHP process. Keep application code read-only for that user. For a 10 MB file limit set `upload_max_filesize=10M` and `post_max_size=12M` or higher.
3. Set these environment variables for the PHP web process and the installer shell. Configure the host's secret manager or PHP/Apache environment for this purpose.

| Variable | Production value |
| --- | --- |
| SCHOOL_ENV | production |
| SCHOOL_DB_HOST | Database hostname |
| SCHOOL_DB_PORT | Database port, usually 3306 |
| SCHOOL_DB_NAME | Shahid database name |
| SCHOOL_AURORA_DB_NAME | Aurora database name |
| SCHOOL_SHAHID_DOMAINS | Exact live hostnames for Shahid, comma-separated |
| SCHOOL_AURORA_DOMAINS | Exact live hostnames for Aurora, comma-separated |
| SCHOOL_KEY | CLI installer only. Select `shahid` or `aurora` |
| SCHOOL_DB_USER | Dedicated database username |
| SCHOOL_DB_PASSWORD | Database account password |

4. On a **fresh** database, run the installer below from the application directory using Bash over SSH. It uses a pre-existing database and reads the administrator password from standard input. The installation shell must have the database credentials configured. Use a password of 12–72 bytes. On an **existing** installation, keep the database, existing administrator and `storage/private/` uploads together. Run the installer once on the existing Shahid database with `SCHOOL_KEY=shahid` to add the new tables and branding. This upgrade uses the existing administrator and preserves school records.

```bash
export SCHOOL_KEY=shahid  # use aurora for the second database
read -r -p "Administrator name: " SCHOOL_ADMIN_NAME
read -r -p "Administrator email: " SCHOOL_ADMIN_EMAIL
export SCHOOL_ADMIN_NAME SCHOOL_ADMIN_EMAIL
read -rs -p "New administrator password: " school_admin_password
printf '\n'
printf '%s\n' "$school_admin_password" | php bin/install.php
unset school_admin_password SCHOOL_ADMIN_NAME SCHOOL_ADMIN_EMAIL
```

5. Enable HTTPS on the domain and redirect HTTP to HTTPS at the host. If TLS terminates at a reverse proxy, preserve the external Host header and use the production environment setting. Production cookies are Secure and the browser installer is disabled. On FastCGI hosts, make the Authorization header available to PHP for Postman Bearer authentication.
6. Open the public homepage and `admin.php` on your domain. Create a draft announcement, check it in a signed-out browser, then publish with today's date and confirm it appears. Check that `/storage/`, `/config.php`, `/database/schema.sql` and `/bin/install.php` return 403 or 404. Open `api/index.php?route=health` to confirm the database and administrator are configured.
7. Back up each school database with its matching upload folder (by default `storage/private/` for Shahid and `storage/aurora/private/` for Aurora). For rollback, restore the previous application release with its matching configuration and data backup.

The four learning images are editorial illustrations. The school crest, portraits and archive photographs are inherited school materials. Confirm approved school branding, content and contact details for the institution operating the domain. Photo credits are in ASSET_SOURCES.md.
